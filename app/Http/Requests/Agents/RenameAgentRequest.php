<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use App\Agents\Dtos\AgentStart;
use App\Http\Requests\RenameRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * @deprecated
 */
#[Scoped]
final class RenameAgentRequest extends RenameRequest
{
    protected function characterLimit(): int
    {
        return AgentStart::NAME_CHARACTER_LIMIT;
    }
}
