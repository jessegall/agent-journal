<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The classes that prune records beside PruneModels: a retention or expiry class that deletes records, and a console
 * command named for pruning. PruningThroughModelsTest reads it.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class PruningThroughModelScan extends ArchitectureValidator
{
    private const string KEEPING_NAME = '/(Retention|Expiry)$/';

    public function key(): string
    {
        return 'pruning-through-models-1';
    }

    /**
     * @return list<string>
     */
    public function collect(ParsedFile $file): array
    {
        $classes = NodeIndex::findInstanceOf($file->statements, Class_::class);
        $pruners = array_filter($classes, self::isPruner(...));

        return array_values(array_map(static fn (Class_ $class) => (string) $class->name, $pruners));
    }

    private static function isPruner(Class_ $class): bool
    {
        $name = (string) $class->name;
        $isKeepingClass = self::regexMatch(self::KEEPING_NAME, $name) === 1 && self::deletes($class);
        $isPruneCommand = str_starts_with($name, 'Prune') && $class->extends?->getLast() === 'Command';

        return $isKeepingClass || $isPruneCommand;
    }

    private static function deletes(Class_ $class): bool
    {
        $calls = NodeIndex::findInstanceOf($class->stmts, Expr\MethodCall::class);

        return array_any($calls, self::isDelete(...));
    }

    private static function isDelete(Expr\MethodCall $call): bool
    {
        return $call->name instanceof Node\Identifier && $call->name->toString() === 'delete';
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a retention class that deletes is found and a prunable model is not', ['tests/Fixtures/PruningThroughModels'], ['NoteRetention']), new FixtureCase('records are pruned only through their model', ['tests/Fixtures/PruningThroughModels'], ['NoteRetention'])];
    }
}
