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
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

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
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a handler yielding what another of its yields runs is found', ['tests/Fixtures/YieldedCommandOverlap'], [['handler' => 'Tests\Fixtures\YieldedCommandOverlap\HandOverAndRemoveHandler', 'line' => 16, 'command' => 'Tests\Fixtures\YieldedCommandOverlap\HandOverAndRemoveCommand', 'yields' => ['App\Inboxes\Commands\HandOverInbox\HandOverInboxCommand', 'App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand'], 'looped' => []]]), new FixtureCase('no handler yields what another of its yields runs', ['tests/Fixtures/YieldedCommandOverlap'], [['handler' => 'Tests\Fixtures\YieldedCommandOverlap\HandOverAndRemoveHandler', 'line' => 16, 'command' => 'Tests\Fixtures\YieldedCommandOverlap\HandOverAndRemoveCommand', 'yields' => ['App\Inboxes\Commands\HandOverInbox\HandOverInboxCommand', 'App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand'], 'looped' => []]])];
    }
}
