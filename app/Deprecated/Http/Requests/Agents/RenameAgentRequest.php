<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Agents;

use App\Agents\Dtos\AgentStart;
use App\Deprecated\Http\Requests\RenameRequest;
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
