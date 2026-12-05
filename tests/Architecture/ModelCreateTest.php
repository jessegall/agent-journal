<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ToolCheck;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A model makes its new rows through one static create, which shadows Eloquent's Model::create([...]), so
 * code can make a row only with the model's own typed arguments.
 * tools/refactoring/model-constructors.php lists each row-making static method named otherwise.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of app and domain.')]
final class ModelCreateTest extends TestCase
{
    private const string HOW_TO_FIX = 'Name these create: ';

    public function test_every_model_makes_its_new_records_through_create(): void
    {
        $check = ToolCheck::run([PHP_BINARY, 'tools/refactoring/model-constructors.php', 'app', 'domain']);

        $this->assertNoResults(trim($check->output()), self::HOW_TO_FIX.$check->output());
    }
}
