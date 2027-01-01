<?php

declare(strict_types=1);

namespace Tests\Extension;

use Generator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Override;
use Tests\Everything\Calls\Caller;
use Tests\Everything\Calls\ToolList;
use Tests\PageSwitches\FindsWideReads;
use Tests\PageSwitches\JudgesIdleReloads;
use Tests\PageSwitches\MakesPageEvents;
use Tests\PageSwitches\PageEvent;
use Tests\PageSwitches\PageTestCase;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\Extensions\MakesExtensionWorld;
use Tests\Support\Extensions\Unreached;

/**
 * Every event the live data of a page of the extension listens for changes that data.
 */
#[WalkerTest]
final class ExtensionReloadTest extends PageTestCase
{
    use FindsWideReads;
    use JudgesIdleReloads {
        JudgesIdleReloads::idleReloadsOf as idleReloadsOfEveryEvent;
    }
    use MakesExtensionWorld;
    use MakesPageEvents;

    /**
     * How many tests the events of a page are divided over.
     */
    private const int TESTS_OF_A_PAGE = 4;

    /**
     * Each command with what it was run with and the events it raised then, found once for a process.
     *
     * @var list<array{class-string, string, list<string>}>
     */
    private static array $runs = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function opens(string $address): bool
    {
        return isset(self::pagesByAddress()[$address]);
    }

    /**
     * @param  string  $address
     * @return int
     */
    protected static function partCountOf(string $address): int
    {
        return self::TESTS_OF_A_PAGE;
    }

    /**
     * @param  string  $address
     * @return array<string, string>
     */
    protected static function knownIdleOf(string $address): array
    {
        return [];
    }

    /**
     * What is read again for an event of the extension that never changed it. A value that listens for an event of the
     * journal listens for a whole group the extension cannot narrow, so what it left unchanged is only listed.
     *
     * @param  array<string, mixed>  $page
     * @param  array<string, string>  $recordIds
     * @param  array<string, list<string>>  $listeners
     * @return array<string, string>
     */
    private function idleReloadsOf(array $page, string $address, array $recordIds, array $listeners): array
    {
        $idle = $this->idleReloadsOfEveryEvent($page, $address, $recordIds, $listeners);

        return array_filter($idle, static function (string $words, string $key): bool {
            $group = Str::afterLast($key, ' for ');

            if (! isset(self::eventGroups()[$group])) {
                return true;
            }

            Unreached::note($group, "no command of the extension changes the value: {$words}");

            return false;
        }, ARRAY_FILTER_USE_BOTH);
    }

    /**
     * Runs each command of the extension that raises the event: an event of the journal cannot be aimed at a record of
     * the extension. On a page about an agent the tools of the extension are called too, as that agent.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function happeningsOf(PageEvent $event): Generator
    {
        foreach ($this->runsRaising($event->name) as [$command, $ending]) {
            if ($this->runCommand($command, 0, $ending)) {
                yield class_basename($command).$ending;
            }
        }

        foreach ($event->idOf('agent') as $agentId) {
            yield from $this->callsByTheAgent($agentId);
        }
    }

    /**
     * Calls each tool of the extension as the agent of the page, when that is the agent that calls.
     *
     * @param  string  $agentId
     * @return Generator<int, string>
     */
    private function callsByTheAgent(string $agentId): Generator
    {
        if ($agentId !== $this->recordIds[self::CALLER]) {
            return;
        }

        foreach (ToolList::of($this->app) as $name) {
            foreach (['', '?'] as $ending) {
                if (ToolList::callerOf($name) === Caller::Agent && $this->callToolAsAgent($name, $ending)) {
                    yield $name.$ending;
                }
            }
        }
    }

    /**
     * The commands that raise the event, each with what it was run with.
     *
     * @param  string  $name
     * @return list<array{class-string, string, list<string>}>
     */
    private function runsRaising(string $name): array
    {
        if (self::$runs === []) {
            self::$runs = $this->tryEveryCommand();
        }

        return array_values(array_filter(self::$runs, static fn (array $run): bool => in_array($name, $run[2], true)));
    }

    /**
     * Runs each command once and takes it back, keeping the events it raised.
     *
     * @return list<array{class-string, string, list<string>}>
     */
    private function tryEveryCommand(): array
    {
        $raisedBefore = $this->raisedNames;
        $runs = [];

        foreach ($this->commandsToRun() as $command) {
            foreach (['', '?'] as $ending) {
                $this->raisedNames = [];

                DB::statement('SAVEPOINT tried');

                if ($this->runCommand($command, 0, $ending)) {
                    $runs[] = [$command, $ending, $this->raisedNames];
                }

                DB::statement('ROLLBACK TO SAVEPOINT tried');
            }
        }

        $this->raisedNames = $raisedBefore;

        return $runs;
    }

    /**
     * @param  PageEvent  $event
     * @return void
     */
    private function noteNotHappened(PageEvent $event): void
    {
        Unreached::note($event->name, 'no command of the extension raises it');
    }

    /**
     * @param  string  $address
     * @param  string  $name
     * @return bool
     */
    private function judgesValue(string $address, string $name): bool
    {
        return $this->declaresValue($address, $name);
    }
}
