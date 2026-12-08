<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;
use App\Support\Reflection\Reflector;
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
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each command handler with the command it handles, the commands it yields, built with new or a static maker of the
 * command inside a yield, and those it yields inside a loop, for the rule that a handler never yields a command
 * another of its yields already runs.
 *
 * @phpstan-type HandlerYields array{handler: string, line: int, command: string, yields: list<string>, looped: list<string>}
 *
 * @implements FileScan<HandlerYields>
 */
final readonly class HandlerYieldScan implements FileScan
{
    public function key(): string
    {
        return 'handler-yields-2';
    }

    /**
     * @return list<HandlerYields>
     */
    public function resultsIn(ParsedFile $file): array
    {
        $found = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Class_::class) as $class) {
            $handler = $class->namespacedName?->toString() ?? '';
            $command = self::handledCommandOf($class);

            if ($command !== '' && Reflector::matchesType($handler, CommandHandler::class)) {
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
        $yields = new NodeFinder()->find($statements, static fn (Node $node) => $node instanceof Yield_ || $node instanceof YieldFrom);
        $commands = [];

        foreach ($yields as $yield) {
            foreach (new NodeFinder()->find([$yield], self::makesClass(...)) as $made) {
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
        $loops = new NodeFinder()->find($class->stmts, self::isLoop(...));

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
        return $class !== '' && Reflector::matchesType($class, Command::class);
    }
}
