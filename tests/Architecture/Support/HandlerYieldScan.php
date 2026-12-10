<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Expr\YieldFrom;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Do_;
use PhpParser\Node\Stmt\For_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\While_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each command handler with the command it handles, the commands it yields, built with new or a static maker of the
 * command inside a yield, and those it yields inside a loop, for the rule that a handler never yields a command
 * another of its yields already runs.
 *
 * @phpstan-type HandlerYields array{handler: string, line: int, command: string, yields: list<string>, looped: list<string>}
 *
 * @extends ArchitectureValidator<HandlerYields>
 */
final readonly class HandlerYieldScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'handler-yields-2';
    }

    /**
     * @return list<HandlerYields>
     */
    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $handler = $class->namespacedName?->toString() ?? '';
            $command = self::handledCommandOf($class);

            if ($command !== '' && ParsedFile::matchesType($handler, CommandHandler::class)) {
                $found[] = ['handler' => $handler, 'line' => $class->getStartLine(), 'command' => $command, 'yields' => self::yieldsOf($class->stmts), 'looped' => self::loopedYieldsOf($class)];
            }
        }

        return $found;
    }

    /**
     * The class of handle()'s first parameter; empty when the class has no such method.
     */
    private static function handledCommandOf(Class_ $class): string
    {
        $type = $class->getMethod('handle')?->params[0]->type ?? null;

        return $type instanceof Name ? $type->toString() : '';
    }

    /**
     * The commands made inside the yields of the statements, each once, in the order they first appear.
     *
     * @param  array<Node>  $statements
     * @return list<string>
     */
    private static function yieldsOf(array $statements): array
    {
        $yields = NodeIndex::find($statements, static fn (Node $node) => $node instanceof Yield_ || $node instanceof YieldFrom);
        $commands = [];

        foreach ($yields as $yield) {
            foreach (NodeIndex::find([$yield], self::makesClass(...)) as $made) {
                $commands[] = self::classOf($made);
            }
        }

        return array_values(array_unique(array_filter($commands, self::isCommand(...))));
    }

    /**
     * The commands the class yields inside a loop, once for each record it goes over.
     *
     * @return list<string>
     */
    private static function loopedYieldsOf(Class_ $class): array
    {
        $loops = NodeIndex::find($class->stmts, self::isLoop(...));

        return self::yieldsOf($loops);
    }

    private static function isLoop(Node $node): bool
    {
        return $node instanceof Foreach_ || $node instanceof For_ || $node instanceof While_ || $node instanceof Do_;
    }

    private static function makesClass(Node $node): bool
    {
        return ($node instanceof New_ || $node instanceof StaticCall) && $node->class instanceof Name;
    }

    private static function classOf(Node $made): string
    {
        $isMade = $made instanceof New_ || $made instanceof StaticCall;

        return $isMade && $made->class instanceof Name ? $made->class->toString() : '';
    }

    private static function isCommand(string $class): bool
    {
        return $class !== '' && ParsedFile::matchesType($class, Command::class);
    }

    // ----------[ Tests ]----------

    /**
     * A handler never yields a command another of its yields already runs, such as removing an agent from its inboxes
     * beside retiring it. A command yielded per record in a loop, and an Open command that finds or makes, do not count.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a handler yielding what another of its yields runs is found', ['tests/Fixtures/YieldedCommandOverlap'], [['handler' => 'Tests\Fixtures\YieldedCommandOverlap\HandOverAndRemoveHandler', 'line' => 16, 'command' => 'Tests\Fixtures\YieldedCommandOverlap\HandOverAndRemoveCommand', 'yields' => ['App\Inboxes\Commands\HandOverInbox\HandOverInboxCommand', 'App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand'], 'looped' => []]]), new FixtureCase('no handler yields what another of its yields runs', ['tests/Fixtures/YieldedCommandOverlap'], [['handler' => 'Tests\Fixtures\YieldedCommandOverlap\HandOverAndRemoveHandler', 'line' => 16, 'command' => 'Tests\Fixtures\YieldedCommandOverlap\HandOverAndRemoveCommand', 'yields' => ['App\Inboxes\Commands\HandOverInbox\HandOverInboxCommand', 'App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand'], 'looped' => []]])];
            }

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
        };
    }
}
