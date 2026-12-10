<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Deprecated\Http\Requests\Web\TargetFormRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request of a chat's page about one of its agents, such as its terminal: the agent its address names, and on the
 * Activity page the tool call a reload opens.
 *
 * @deprecated
 */
#[Scoped]
final class ChatAgentPageRequest extends TargetFormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['call' => [
            'sometimes',
            'ulid',
        ]];
    }

    /**
     * The tool call the Activity page's reload opens.
     */
    public function toolCallId(): string
    {
        return $this->string('call')->toString();
    }

    protected function targetParameter(): string
    {
        return 'agent';
    }
}
