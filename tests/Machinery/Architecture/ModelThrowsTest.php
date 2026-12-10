<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Validators\ModelThrowValidator;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A model throws only inside a method named assert<What>, which its other methods call.
 * ModelThrowValidator lists every throw in a model method of another name.
 */
#[TimeLimit(seconds: 15, reason: 'A cold scan cache parses every model file.')]
final class ModelThrowsTest extends TestCase
{
    private const string HOW_TO_FIX = 'Move each throw into an assert method under Asserts: ';

    private const string FIXTURE = 'tests/Fixtures/ModelThrows/ThrowsOutsideAnAssert.php';

    public function test_every_model_throws_only_from_an_assert_method(): void
    {
        $output = $this->validateOutput(...self::modelPaths());

        $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
    }

    public function test_a_throw_outside_an_assert_method_is_listed(): void
    {
        $this->assertStringContainsString(self::FIXTURE.':20', $this->validateOutput(self::FIXTURE));
    }

    private function validateOutput(string ...$paths): string
    {
        return self::validatorFaults(ModelThrowValidator::class, ...$paths);
    }
}
