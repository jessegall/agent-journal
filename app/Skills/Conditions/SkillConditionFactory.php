<?php

declare(strict_types=1);

namespace App\Skills\Conditions;

use App\Agents\Enums\AccessType;
use App\Assignments\Policies\AssignmentPolicy;
use App\Drivers\DriverKey;
use App\Sessions\Data\ProfileBase;
use App\Sessions\Support\StartProfileKey;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Data\ProviderKey;
use App\Skills\Dtos\AccessRequirement;
use Spatie\LaravelData\Data;

/**
 * Builds skill conditions for a skill's condition() method. What it builds is checked like a stored condition before
 * it is evaluated.
 */
final class SkillConditionFactory
{
    public static function everyone(): EveryoneSkillCondition
    {
        return new EveryoneSkillCondition();
    }

    public static function granted(AccessRequirement ...$requirements): SkillGrantCondition
    {
        return new SkillGrantCondition(array_values($requirements));
    }

    /**
     * An actor whose profile lets it hand work to others: the guidance for coordinating the journal's work.
     */
    public static function dispatchesWork(): SkillGrantCondition
    {
        return self::granted(new AccessRequirement(AssignmentPolicy::class, AccessType::Delegate));
    }

    public static function profiles(StartProfileKey ...$keys): SkillProfileCondition
    {
        return new SkillProfileCondition(array_values($keys));
    }

    public static function profileBases(ProfileBase ...$bases): SkillProfileBaseCondition
    {
        return new SkillProfileBaseCondition(array_values($bases));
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
