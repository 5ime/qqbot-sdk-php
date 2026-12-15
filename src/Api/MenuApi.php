<?php
declare(strict_types=1);

namespace QQBot\Api;

/** 全局自定义菜单 */
class MenuApi extends AbstractApi
{
    /** 查询全局自定义菜单 */
    public function get(): array
    {
        return $this->request('GET', '/v2/menu') ?? [];
    }

    /** 修改全局自定义菜单 */
    public function update(array $body): array
    {
        return $this->request('PUT', '/v2/menu', [], $body) ?? [];
    }
}
