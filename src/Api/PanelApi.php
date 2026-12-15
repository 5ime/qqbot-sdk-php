<?php
declare(strict_types=1);

namespace QQBot\Api;

/** 指令面板 */
class PanelApi extends AbstractApi
{
    /** 查询指令面板列表 */
    public function list(array $query = []): array
    {
        return $this->request('GET', '/v2/panels', $query) ?? [];
    }

    /** 创建指令面板 */
    public function create(array $body): array
    {
        return $this->request('POST', '/v2/panels', [], $body) ?? [];
    }

    /** 查询指令面板详情 */
    public function get(string $panelId): array
    {
        return $this->request('GET', "/v2/panels/{$this->encode($panelId)}") ?? [];
    }

    /** 修改指令面板 */
    public function update(string $panelId, array $body): array
    {
        return $this->request('PUT', "/v2/panels/{$this->encode($panelId)}", [], $body) ?? [];
    }

    /** 删除指令面板 */
    public function delete(string $panelId)
    {
        return $this->request('DELETE', "/v2/panels/{$this->encode($panelId)}");
    }

    /** 修改指令面板关联对象 */
    public function updateTarget(string $panelId, array $body)
    {
        return $this->request('PUT', "/v2/panels/{$this->encode($panelId)}/target", [], $body);
    }
}
