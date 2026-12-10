<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Conditions;

use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Data\ProviderKey;
use Spatie\LaravelData\Data;
use App\Deprecated\Skills\Conditions\EveryoneSkillCondition;
use App\Deprecated\Skills\Conditions\SkillProfileCondition;
use App\Deprecated\Skills\Conditions\SkillDriverCondition;
use App\Deprecated\Skills\Conditions\SkillProviderCondition;
use App\Deprecated\Skills\Conditions\SkillEnvironmentCondition;
use App\Deprecated\Skills\Conditions\NamedSkillCondition;
use App\Deprecated\Skills\Conditions\AllSkillCondition;
use App\Deprecated\Skills\Conditions\AnySkillCondition;
use App\Deprecated\Skills\Conditions\NegatedSkillCondition;

/**
 * Builds skill conditions for a skill's condition() method. What it builds is checked like a stored condition before
 * it is evaluated.
 *
 * @deprecated
 */
final class SkillConditionFactory
{
    public static function everyone(): EveryoneSkillCondition
    {
        return new EveryoneSkillCondition();
    }

    public static function profiles(StartProfileKey ...$keys): SkillProfileCondition
    {
        return new SkillProfileCondition(array_values($keys));
    }

    public static function drivers(DriverKey ...$keys): SkillDriverCondition
    {
        return new SkillDriverCondition(array_values($keys));
    }

    public static function providers(ProviderKey ...$keys): SkillProviderCondition
    {
        return new SkillProviderCondition(array_values($keys));
    }

    public static function environments(string ...$keys): SkillEnvironmentCondition
    {
        return new SkillEnvironmentCondition(array_values($keys));
    }

    /**
     * A condition type registered under an owner-prefixed key, with its parameters at the given schema version.
     */
    public static function named(string $key, Data $parameters, int $version = 1): NamedSkillCondition
    {
        return new NamedSkillCondition($key, $version, $parameters->toArray());
    }

    public static function all(SkillCondition ...$children): AllSkillCondition
    {
        return new AllSkillCondition(array_values($children));
    }

    public static function any(SkillCondition ...$children): AnySkillCondition
    {
        return new AnySkillCondition(array_values($children));
    }

    public static function not(SkillCondition $child): NegatedSkillCondition
    {
        return new NegatedSkillCondition($child);
    }
}
