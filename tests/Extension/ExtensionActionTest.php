<?php

declare(strict_types=1);

namespace Tests\Extension;

use App\Models\User;
use Override;
use Tests\Everything\Calls\RunsEveryAction;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\Extensions\Unreached;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Runs every command of the extension that a page may run, with each input its rules give, as two users.
 */
#[WalkerTest]
#[TimeLimit(60, 'it runs a command with each of its inputs as two users')]
class ExtensionActionTest extends ExtensionTestCase
{
    use RunsEveryAction;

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
        $this->actingAs(User::query()->findOrFail($actorId));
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
