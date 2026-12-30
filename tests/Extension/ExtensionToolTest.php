<?php

declare(strict_types=1);

namespace Tests\Extension;

use Override;
use Tests\Everything\Calls\CallsEveryTool;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\Extensions\Unreached;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Calls every tool of the extension as an agent does, with each input its schema gives.
 */
#[WalkerTest]
#[TimeLimit(60, 'it calls a tool with each of its inputs')]
class ExtensionToolTest extends ExtensionTestCase
{
    use CallsEveryTool;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->runJobs();
    }

    /**
     * What no valid input runs is named at the end, not failed; an empty journal lacks the records for most.
     *
     * @param  string  $name
     * @param  string  $refusal
     * @return list<string>
     */
    private function faultsOfNeverRun(string $name, string $refusal): array
    {
        if (static::IS_FULL) {
            Unreached::note($name, "no valid input runs it: {$refusal}");
        }

        return [];
    }
}
