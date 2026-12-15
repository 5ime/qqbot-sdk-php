<?php
declare(strict_types=1);

namespace QQBot\Http;

use QQBot\Exception\HttpException;

/**
 * 基于 cURL 的传输层。负责发请求、解析响应、网络层重试。
 */
class HttpClient
{
    const DEFAULT_BASE_URI = 'https://api.bot.qq.com';

    /** @var string */
    private $baseUri;

    /** @var float 连接超时（秒） */
    private $connectTimeout;

    /** @var float 总超时（秒） */
    private $timeout;

    /** @var int 网络错误/5xx/429 重试次数 */
    private $retries;

    /** @var int 重试基础间隔（毫秒） */
    private $retryDelay;

    /** @var callable|null 返回 Authorization 头的值 */
    private $authResolver;

    /** @var array 全局默认请求头 */
    private $defaultHeaders;

    /** @var bool 是否校验证书 */
    private $sslVerify;

    /** @var string|null CA 证书路径 */
    private $caBundle;

    public function __construct(array $options = [])
    {
        $this->baseUri = rtrim($options['base_uri'] ?? self::DEFAULT_BASE_URI, '/');
        $this->connectTimeout = (float) ($options['connect_timeout'] ?? 5.0);
        $this->timeout = (float) ($options['timeout'] ?? 10.0);
        $this->retries = (int) ($options['retries'] ?? 2);
        $this->retryDelay = (int) ($options['retry_delay'] ?? 300);
        $this->authResolver = $options['auth_resolver'] ?? null;
        $this->defaultHeaders = $options['headers'] ?? [];
        $this->sslVerify = (bool) ($options['ssl_verify'] ?? true);
        $this->caBundle = $options['ca_bundle'] ?? null;
    }

    public function setAuthResolver(callable $resolver): void
    {
        $this->authResolver = $resolver;
    }

    public function getBaseUri(): string
    {
        return $this->baseUri;
    }

    /**
     * 发起请求。
     *
     * @param string      $method  HTTP 方法
     * @param string      $path    路径（相对 baseUri，或以 http 开头的绝对 URL）
     * @param array       $query   URL 查询参数
     * @param array|null  $body    JSON 请求体；null 表示无 body
     * @param array       $headers 额外请求头
     * @param bool        $auth    是否附带鉴权头
     * @return Response
     * @throws HttpException
     */
    public function request(
        string $method,
        string $path,
        array $query = [],
        ?array $body = null,
        array $headers = [],
        bool $auth = true
    ): Response {
        $url = $this->buildUrl($path, $query);

        $allHeaders = array_merge([
            'Accept' => 'application/json',
            'User-Agent' => 'qqbot-php-sdk/1.0',
        ], $this->defaultHeaders, $headers);

        if ($auth && $this->authResolver !== null) {
            $token = call_user_func($this->authResolver);
            if ($token) {
                $allHeaders['Authorization'] = $token;
            }
        }

        if ($body !== null) {
            $allHeaders['Content-Type'] = 'application/json; charset=utf-8';
        }

        $attempt = 0;
        $maxAttempts = $this->retries + 1;
        $lastError = null;
        $lastResponse = null;

        while ($attempt < $maxAttempts) {
            if ($attempt > 0) {
                usleep($this->retryDelay * 1000 * $attempt);
            }
            $attempt++;

            try {
                $response = $this->doRequest($url, $method, $body, $allHeaders);
                $lastResponse = $response;
                $status = $response->getStatusCode();

                // 需要重试：限流或服务端错误
                if ($status === 429 || $status >= 500) {
                    if ($status === 429) {
                        $retryAfter = $response->getHeader('Retry-After');
                        if ($retryAfter !== null && is_numeric($retryAfter)) {
                            $this->retryDelay = max($this->retryDelay, (int) $retryAfter * 1000);
                        }
                    }
                    $lastError = new HttpException(
                        "HTTP {$status}: " . mb_substr($response->getBody(), 0, 300),
                        $status,
                        $response->getBody(),
                        null,
                        ['url' => $url, 'method' => $method]
                    );
                    continue;
                }

                return $response;
            } catch (\Throwable $e) {
                $lastError = $e;
            }
        }

        if ($lastResponse !== null && $lastError instanceof HttpException) {
            throw $lastError;
        }
        throw new HttpException(
            '请求失败: ' . ($lastError ? $lastError->getMessage() : '未知错误'),
            0,
            $lastResponse ? $lastResponse->getBody() : '',
            $lastError instanceof \Throwable ? $lastError : null,
            ['url' => $url, 'method' => $method]
        );
    }

    /**
     * @throws HttpException
     */
    private function doRequest(string $url, string $method, ?array $body, array $headers): Response
    {
        $ch = curl_init();
        if ($ch === false) {
            throw new HttpException('无法初始化 cURL');
        }

        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }

        $responseHeaders = [];
        $options = [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => false,
            CURLOPT_CONNECTTIMEOUT_MS => (int) ($this->connectTimeout * 1000),
            CURLOPT_TIMEOUT_MS => (int) ($this->timeout * 1000),
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_HEADERFUNCTION => function ($curl, $headerLine) use (&$responseHeaders) {
                $length = strlen($headerLine);
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return $length;
            },
        ];

        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if (!$this->sslVerify) {
            $options[CURLOPT_SSL_VERIFYPEER] = false;
            $options[CURLOPT_SSL_VERIFYHOST] = 0;
        } elseif ($this->caBundle !== null) {
            $options[CURLOPT_CAINFO] = $this->caBundle;
        }

        curl_setopt_array($ch, $options);
        $rawBody = curl_exec($ch);
        $error = curl_error($ch);
        $errno = curl_errno($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($rawBody === false) {
            throw new HttpException('cURL 错误: ' . $error, $errno, '', null, ['url' => $url]);
        }

        return new Response($status, $responseHeaders ?? [], (string) $rawBody);
    }

    private function buildUrl(string $path, array $query): string
    {
        $url = preg_match('#^https?://#i', $path) ? $path : $this->baseUri . '/' . ltrim($path, '/');
        if (!empty($query)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }
        return $url;
    }
}
