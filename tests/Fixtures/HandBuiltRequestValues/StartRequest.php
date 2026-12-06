<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandBuiltRequestValues;

use App\Profiles\ProfileKey;
use App\Drivers\DriverKey;
use App\Agents\Dtos\AgentStart;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A plain form request that makes its value by hand twice, field by field and from itself, instead of extending
 * DataFormRequest.
 */
final class StartRequest extends FormRequest
{
    public function startByHand(): AgentStart
    {
        return new AgentStart('Writer', DriverKey::fromString('claude'), 'account', 'haiku', 'low', ProfileKey::fromString('agent'));
    }

    public function startFromTheForm(): AgentStart
    {
        return AgentStart::from($this);
    }
}
