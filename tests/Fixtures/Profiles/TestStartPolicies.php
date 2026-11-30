<?php

declare(strict_types=1);

namespace Tests\Fixtures\Profiles;

use App\Agents\Drivers\DefaultDrivers;
use App\Support\AgentImage;
use App\Values\ProfileBase;
use App\Values\ProfileStartPolicy;
use Illuminate\Container\Container;

/**
 * The global default start policy of a profile type, pinned to Claude Code, as tests that only need a valid policy
 * use.
 */
final class TestStartPolicies
{
    public static function for(ProfileBase $type): ProfileStartPolicy
    {
        return ProfileStartPolicy::defaultsFor(
            $type,
            DefaultDrivers::CLAUDE_CODE,
            hash('sha256', "test defaults of {$type->key}"),
            Container::getInstance()->make(AgentImage::class),
        );
    }
}
