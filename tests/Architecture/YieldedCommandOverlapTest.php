<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\HandlerYieldScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A handler never yields a command that another of its yielded commands already runs further down: a
 * handler that retires an agent does not also remove it from its inboxes, since retiring does that.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of app and the domains.')]
final class YieldedCommandOverlapTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/YieldedCommandOverlap';

    private const string ADVICE = 'Drop the yield: the other command the handler yields already runs it.';

    public function test_a_handler_yielding_what_another_of_its_yields_runs_is_found(): void
    {
        $found = self::faultsIn([base_path(self::FIXTURES)], [app_path(), ...DomainFileReader::domainCode()]);

        $this->assertSame(['RetireAndRemoveHandler yields RemoveInboxMembersCommand, which RetireAgentCommand runs'], array_map(self::shortOf(...), $found));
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
            foreach ($handler['yields'] as $first) {
                $reached = self::reachedFrom($first, $runs);

                foreach (array_intersect($handler['yields'], $reached) as $second) {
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
     * @return list<array{handler: string, line: int, command: string, yields: list<string>}>
     */
    private static function handlersIn(array $folders): array
    {
        return array_merge(...array_values(ScanCache::findingsInFolders(new HandlerYieldScan(), $folders)));
    }

    /**
     * The fault with each class named by its short name.
     */
    private static function shortOf(string $fault): string
    {
        return (string) preg_replace('/(?:\w+\\\\)+(\w+)/', '$1', $fault);
    }
}
