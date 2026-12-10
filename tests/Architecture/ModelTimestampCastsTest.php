<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Validators\ModelTimestampCastValidator;

/**
 * A model never casts created_at or updated_at: Eloquent already reads its timestamps as the project's immutable
 * dates.
 */
final class ModelTimestampCastsTest extends TestCase
{
    public function test_no_model_casts_its_timestamps(): void
    {
        $faults = self::validatorFaults(ModelTimestampCastValidator::class, 'app', 'domain');

        $this->assertNoResults($faults, 'Remove these timestamp casts.');
    }
}
