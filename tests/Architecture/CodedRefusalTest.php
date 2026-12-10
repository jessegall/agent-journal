<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\CodedRefusalValidator;
use Tests\Fixtures\Architecture\Refusals\UncodedRefusal;

/**
 * Every refusal a route renders carries a refusal code, so a caller can act on it without
 * reading the message.
 */
final class CodedRefusalTest extends TestCase
{
    public function test_every_rendered_refusal_carries_a_code(): void
    {
        $this->assertNoResults(ArchitectureTester::findingsOf(CodedRefusalValidator::class));
    }

    public function test_a_refusal_without_a_code_is_found(): void
    {
        $found = self::validatorFindings(CodedRefusalValidator::class, ['tests/Fixtures/Architecture/Refusals']);

        $this->assertSame([UncodedRefusal::class], array_merge([], ...array_values($found)));
    }
}
