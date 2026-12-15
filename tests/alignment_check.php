<?php
/**
 * 端点对齐检查：把 SDK 实际实现的端点与文档端点清单（doc_endpoints.json）
 * 做规范化双向比对，报告文档有而 SDK 无的真缺口。
 *
 * 文档清单由官方 API v2 文档站的 JS 渲染文本提取而来，固化在 tests/ 下，
 * 因此本脚本自包含，不依赖 /tmp 缓存。文档更新时需重新生成该 JSON。
 */

$root = dirname(__DIR__);
$doc = json_decode(file_get_contents(__DIR__ . '/doc_endpoints.json'), true);

/** 把 METHOD /path 归一：占位符与示例 ID 统一成 {} */
function canon(string $method, string $path): string
{
    $segs = [];
    foreach (explode('/', trim(parse_url($path, PHP_URL_PATH), '/')) as $seg) {
        if (preg_match('/^\{[^}]*\}$/', $seg)
            || preg_match('/^[0-9a-fA-F]{8,}$/', $seg)
            || preg_match('/^\d{2,}$/', $seg)
            || preg_match('/^st_[a-z0-9]+$/', $seg)
            || preg_match('/^p_[a-z0-9]+$/', $seg)) {
            $segs[] = '{}';
        } else {
            $segs[] = $seg;
        }
    }
    return $method . ' /' . implode('/', $segs);
}

/** 是否纯示例端点（路径里所有动态段都是具体 ID，没有命名占位符） */
function isExampleOnly(string $path): bool
{
    $segs = explode('/', trim($path, '/'));
    $hasPlaceholder = false;
    foreach ($segs as $seg) {
        if (preg_match('/^\{[^}]*\}$/', $seg)) {
            $hasPlaceholder = true;
        }
    }
    // 没有占位符且含长 ID 段 → 示例展示，跳过
    if ($hasPlaceholder) {
        return false;
    }
    foreach ($segs as $seg) {
        if (preg_match('/^[0-9a-fA-F]{8,}$/', $seg) || preg_match('/^\d{4,}$/', $seg)) {
            return true;
        }
    }
    return false;
}

// 文档端点（规范化，排除纯示例）
$docSet = [];
foreach ($doc as $entry) {
    [$m, $p] = explode(' ', $entry, 2);
    if (isExampleOnly($p)) {
        continue;
    }
    $docSet[canon($m, $p)] = $entry;
}

// SDK 端点
$sdkSet = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/src'));
foreach ($it as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }
    $src = file_get_contents($file->getPathname());
    if (preg_match_all(
        "/request\(\s*'(GET|POST|PUT|PATCH|DELETE)'\s*,\s*[\"']([^\"']+)[\"']/",
        $src,
        $matches,
        PREG_SET_ORDER
    )) {
        foreach ($matches as $m) {
            $sdkSet[canon($m[1], $m[2])] = $file->getFilename();
        }
    }
}

$missing = array_diff_key($docSet, $sdkSet);
$extra = array_diff_key($sdkSet, $docSet);

echo "文档端点(去示例): " . count($docSet) . "  SDK 端点: " . count($sdkSet) . "\n\n";

if ($missing) {
    echo "=== 文档有、SDK 无（真缺口）===\n";
    foreach ($missing as $key => $orig) {
        echo "  $orig\n";
    }
    echo "\n";
} else {
    echo "=== 文档端点全部覆盖 ✓\n\n";
}

if ($extra) {
    echo "=== SDK 有、文档清单无（需人工确认）===\n";
    foreach ($extra as $key => $file) {
        echo "  $key  [$file]\n";
    }
    echo "\n";
}

echo "RESULT: " . (empty($missing) && empty($extra) ? 'FULLY ALIGNED' : (empty($missing) ? 'NO MISSING (extra only)' : count($missing) . ' MISSING')) . "\n";
exit(empty($missing) ? 0 : 1);
