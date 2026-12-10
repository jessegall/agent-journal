<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\HandlerYieldScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A handler never yields a command another of its yields already runs, such as removing an agent from its inboxes
 * beside retiring it. A command yielded per record in a loop, and an Open command that finds or makes, do not count.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of app and the domains.')]
final class YieldedCommandOverlapTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/YieldedCommandOverlap';

    private const string ADVICE = 'Drop the yield: the other command the handler yields already runs it.';

    public function test_a_handler_yielding_what_another_of_its_yields_runs_is_found(): void
    {
        $found = self::faultsIn([base_path(self::FIXTURES)], [app_path(), ...DomainFileReader::domainCode()]);

        $expected = ['HandOverAndRemoveHandler yields RemoveInboxMembersCommand, which HandOverInboxCommand runs'];

        $this->assertSame($expected, array_map(self::shortOf(...), $found));
    }

    public function test_no_handler_yields_what_another_of_its_yields_runs(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertNoResults(self::faultsIn($folders, $folders), self::ADVICE);
    }

    /**
     * @param  list<string>  $handlerFolders
     * @param  list<string>  $commandFolders
     * @return list<string>
     */
    private static function faultsIn(array $handlerFolders, array $commandFolders): array
    {
        $runs = self::yieldsByCommand($commandFolders);
        $faults = [];

        foreach (self::handlersIn($handlerFolders) as $handler) {
            foreach (array_diff($handler['yields'], $handler['looped']) as $first) {
                $reached = self::reachedFrom($first, $runs);
                $repeated = array_filter(array_intersect($handler['yields'], $reached), self::repeatsWork(...));

                foreach ($repeated as $second) {
                    $faults[] = "{$handler['handler']} yields {$second}, which {$first} runs";
                }
            }
        }

        return $faults;
    }

    /**
     * Every command the command's handler runs, through its yields and their handlers' yields; the command itself is left out.
     *
     * @param  array<string, list<string>>  $runs
     * @return list<string>
     */
    private static function reachedFrom(string $command, array $runs): array
    {
        $reached = [];
        $waiting = $runs[$command] ?? [];

        while ($waiting !== []) {
            $next = array_shift($waiting);

            if ($next === $command || in_array($next, $reached, true)) {
                continue;
            }

            $reached[] = $next;
            array_push($waiting, ...($runs[$next] ?? []));
        }

        return $reached;
    }

    /**
     * The commands each command's handler yields, by the command.
     *
     * @param  list<string>  $folders
     * @return array<string, list<string>>
     */
    private static function yieldsByCommand(array $folders): array
    {
        $runs = [];

        foreach (self::handlersIn($folders) as $handler) {
            $runs[$handler['command']] = $handler['yields'];
        }

        return $runs;
    }

    /**
     * @param  list<string>  $folders
     * @return list<array{handler: string, line: int, command: string, yields: list<string>, looped: list<string>}>
     */
    private static function handlersIn(array $folders): array
    {
        return array_merge(...array_values(ArchitectureTester::findingsInFolders(HandlerYieldScan::class, $folders)));
    }

    /**
     * Whether running the command twice repeats work: an Open command finds what is there or makes it.
     */
    private static function repeatsWork(string $command): bool
    {
        return ! str_starts_with(class_basename($command), 'Open');
    }

    /**
     * The fault with each class named by its short name.
     */
    private static function shortOf(string $fault): string
    {
        return (string) preg_replace('/(?:\w+\\\\)+(\w+)/', '$1', $fault);
    }
}
