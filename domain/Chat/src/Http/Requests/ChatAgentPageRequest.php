<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Requests\Web\TargetFormRequest;

/**
 * The request of a chat's page about one of its agents, such as its terminal: the agent its address names.
 */
final class ChatAgentPageRequest extends TargetFormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    protected function targetParameter(): string
    {
        return 'agent';
    }
}
