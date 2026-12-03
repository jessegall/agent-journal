<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use App\Agents\Dtos\AgentStart;
use App\Http\Requests\DataFormRequest;

/**
 * The owner starts an agent: its name, profile, driver, account, model and effort, checked against AgentStart's rules.
 *
 * @extends DataFormRequest<AgentStart>
 */
final class StartAgentRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return AgentStart::class;
    }
}
