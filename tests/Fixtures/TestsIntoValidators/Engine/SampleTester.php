<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestsIntoValidators\Engine;

use Tests\Fixtures\TestsIntoValidators\Validators\LineLengthValidator;
use Tests\Fixtures\TestsIntoValidators\Validators\ShoutValidator;
use Tests\Fixtures\TestsIntoValidators\Validators\SilentValidator;

/**
 * The tester the tests-into-validators fixture registers its rules in.
 */
final class SampleTester
{
    private const array VALIDATORS = [
        SilentValidator::class,
    ];

    private const array FACT_SCANS = [
        LineLengthValidator::class,
        ShoutValidator::class,
    ];
}
