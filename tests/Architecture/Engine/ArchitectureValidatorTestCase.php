<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

/**
 * The tests a validator holds beside its fixtures: a validator's tests() gives an anonymous class extending this one.
 *
 * @template TFact
 */
abstract class ArchitectureValidatorTestCase extends SelfTestCase
{
    /**
     * @param  ArchitectureValidator<TFact>  $validator
     */
    public function __construct(protected readonly ArchitectureValidator $validator)
    {
        parent::__construct();
    }

    /**
     * The fixtures the rule proves itself on; ArchitectureTest checks each one.
     *
     * @return list<FixtureCase>
     */
    public function fixtures(): array
    {
        return [];
    }
}
