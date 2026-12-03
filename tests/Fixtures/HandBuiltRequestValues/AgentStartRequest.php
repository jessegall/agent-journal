<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandBuiltRequestValues;

use App\Agents\Dtos\AgentStart;
use App\Http\Requests\DataFormRequest;

/**
 * A data form request as it should be: it names its value, which brings its own rules, casts and names.
 *
 * @extends DataFormRequest<AgentStart>
 */
final class AgentStartRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return AgentStart::class;
    }
}
