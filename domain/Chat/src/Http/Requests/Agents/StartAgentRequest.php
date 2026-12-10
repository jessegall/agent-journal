<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests\Agents;

use App\Deprecated\Http\Requests\DataFormRequest;
use Domain\Chat\Dtos\StartAgentChatInput;
use Illuminate\Container\Attributes\Scoped;

/**
 * The owner starts a new chat with an agent of the chosen profile, driver, account, model and effort.
 *
 * @extends DataFormRequest<StartAgentChatInput>
 *
 * @deprecated
 */
#[Scoped]
final class StartAgentRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return StartAgentChatInput::class;
    }
}
