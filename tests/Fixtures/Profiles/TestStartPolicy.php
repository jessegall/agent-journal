<?php

declare(strict_types=1);

namespace Tests\Fixtures\Profiles;

use App\Agents\Enums\ExecutionModeType;
use App\Processes\Data\ExecutionBudget;
use App\Sessions\Data\ProfileBase;
use App\Sessions\Data\ProfileOrigin;
use App\Sessions\Data\ProfileStartPolicy;
use App\Sessions\Enums\PolicyOriginType;
use App\Sessions\Data\ExecutionPolicy;
use App\Sessions\Data\StopConditionList;
use App\Support\AgentImage;
use Illuminate\Container\Container;

/**
 * The start policy a profile base gets by default, as a test's authority hands it.
 */
final class TestStartPolicy
{
    public static function for(ProfileBase $type): ProfileStartPolicy
    {
        $image = Container::getInstance()->make(AgentImage::class);
        $mode = $type->executionMode;
        $reference = $mode === ExecutionModeType::RequiredContainer ? $image->reference : null;
        $origin = ProfileOrigin::from([
            'configuration_digest' => hash('sha256', "test defaults of {$type->key}"),
            'origins' => array_map(fn (string $field) => [
                'field' => $field,
                'origin' => PolicyOriginType::GlobalDefault,
            ], ['preferredDriver', 'access', 'stopConditions', 'execution']),
        ]);

        $access = $type->defaultAccess();
        $stopConditions = StopConditionList::of($type->defaultStopConditions());
        return new ProfileStartPolicy(
            null,
            $access,
            $stopConditions,
            new ExecutionPolicy($mode, $reference, ExecutionBudget::defaults(), []),
            $origin,
        );
    }
}
