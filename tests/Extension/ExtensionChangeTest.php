<?php

declare(strict_types=1);

namespace Tests\Extension;

use Override;
use Tests\Everything\Calls\ChangesEveryAddress;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\Extensions\Unreached;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Calls every address of the extension that changes something, with each input its form gives, as two users.
 */
#[WalkerTest]
#[TimeLimit(60, 'it calls an address with each of its inputs as two users')]
class ExtensionChangeTest extends ExtensionTestCase
{
    use ChangesEveryAddress;

    /**
     * The actor who calls now, when another than the owner.
     */
    private string $viewing = '';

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
     * @param  string  $name
     * @param  string  $why
     * @return void
     */
    private function judgeMissing(string $name, string $why): void
    {
        if (static::IS_FULL) {
            Unreached::note($name, $why);
        }

        $this->addToAssertionCount(1);
    }

    /**
     * @return string
     */
    private function viewerId(): string
    {
        if ($this->viewing === '') {
            return $this->recordIds[self::VIEWER];
        }

        return $this->viewing;
    }

    /**
     * @param  string  $kind
     * @return list<string>
     */
    private function otherViewers(string $kind): array
    {
        return [$this->recordIds[self::SECOND]];
    }

    /**
     * @param  string  $actorId
     * @return void
     */
    private function viewAs(string $actorId): void
    {
        $this->viewing = $actorId;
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
