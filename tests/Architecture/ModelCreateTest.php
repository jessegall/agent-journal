<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Validators\ModelConstructorValidator;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A model makes its new rows through one static create, which shadows Eloquent's Model::create([...]), so
 * code can make a row only with the model's own typed arguments.
 * ModelConstructorValidator lists each row-making static method named otherwise.
 */
#[TimeLimit(seconds: 15, reason: 'A cold scan cache parses every model file.')]
final class ModelCreateTest extends TestCase
{
    private const string HOW_TO_FIX = 'Name these create: ';

    public function test_every_model_makes_its_new_records_through_create(): void
    {
        $faults = self::validatorFaults(ModelConstructorValidator::class, ...self::modelPaths());

        $this->assertNoResults($faults, self::HOW_TO_FIX.$faults);
    }
}
