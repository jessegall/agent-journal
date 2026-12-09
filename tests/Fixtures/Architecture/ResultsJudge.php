<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture;

use Tests\Architecture\TestCase;

/**
 * An architecture test with no test of its own, through which a unit test asks the shared assertion to judge findings.
 */
final class ResultsJudge extends TestCase
{
    /** @param  string|array<array-key, mixed>  $findings */
    public function validate(string|array $findings): void
    {
        $this->assertNoResults($findings);
    }
}
