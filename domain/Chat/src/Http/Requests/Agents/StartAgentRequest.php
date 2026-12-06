<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests\Agents;

use App\Agents\Dtos\AgentStart;
use App\Http\Requests\DataFormRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The owner starts an agent: its name, profile, driver, account, model and effort, checked against AgentStart's rules.
 *
 * @extends DataFormRequest<AgentStart>
 */
#[Scoped]
final class StartAgentRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return AgentStart::class;
    }
}
