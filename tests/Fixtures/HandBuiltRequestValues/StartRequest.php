<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandBuiltRequestValues;

use App\Agents\Dtos\AgentStart;
use App\Agents\Dtos\AgentStartConfiguration;
use App\Drivers\DriverKey;
use App\Sessions\Support\StartProfileKey;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A plain form request that makes its value by hand twice, field by field and from itself, instead of extending
 * DataFormRequest.
 */
final class StartRequest extends FormRequest
{
    public function startByHand(): AgentStart
    {
        return new AgentStart('Writer', new AgentStartConfiguration(
            DriverKey::fromString('claude'),
            'account',
            'haiku',
            'low',
        ), StartProfileKey::fromString('agent'));
    }

    public function startFromTheForm(): AgentStart
    {
        return AgentStart::from($this);
    }
}
