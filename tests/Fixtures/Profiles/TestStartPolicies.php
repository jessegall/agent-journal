<?php

declare(strict_types=1);

namespace Tests\Fixtures\Profiles;

use App\Support\AgentImage;
use App\Profiles\Data\ProfileBase;
use App\Profiles\Data\ProfileStartPolicy;
use Illuminate\Container\Container;

/**
 * The start policy a profile base gets by default, as a test's authority hands it.
 */
final class TestStartPolicies
{
    public static function for(ProfileBase $type): ProfileStartPolicy
    {
        return ProfileStartPolicy::defaultsFor(
            $type,
            null,
            hash('sha256', "test defaults of {$type->key}"),
            Container::getInstance()->make(AgentImage::class),
        );
    }
}
