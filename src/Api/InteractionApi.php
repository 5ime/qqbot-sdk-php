<?php
declare(strict_types=1);

namespace QQBot\Api;

/** 互动回调响应、菜单、指令面板 */
class InteractionApi extends AbstractApi
{
    /** 互动事件响应 (PUT /interactions/{interaction_id}) */
    public function respond(string $interactionId, array $body)
    {
        return $this->request('PUT', "/interactions/{$this->encode($interactionId)}", [], $body);
    }
}
