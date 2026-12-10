<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The static calls and the new of a file on a named class, each with its line, the class it stands in and the class
 * and method it calls; a new calls the method "new".
 *
 * @phpstan-type StaticModelCall array{line: int, site: string, class: string, method: string}
 *
 * @extends ArchitectureValidator<StaticModelCall>
 */
final readonly class StaticModelCallScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'static-model-calls-1';
    }

    /**
     * @return list<StaticModelCall>
     */
    public function collect(ParsedFile $file): array
    {
        $calls = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\ClassLike::class) as $type) {
            $site = $type->namespacedName?->toString() ?? '';

            /** @var list<Expr\StaticCall|Expr\New_> $named */
            $named = NodeIndex::find($type->stmts, self::isNamedCall(...));

            foreach ($named as $call) {
                $calls[] = self::callOf($call, $site);
            }
        }

        return $calls;
    }

    private static function isNamedCall(Node $node): bool
    {
        $isStatic = $node instanceof Expr\StaticCall && $node->name instanceof Node\Identifier;
        $isNew = $node instanceof Expr\New_;

        return ($isStatic || $isNew) && $node->class instanceof Node\Name && ! $node->class->isSpecialClassName();
    }

    /**
     * @return StaticModelCall
     */
    private static function callOf(Expr\StaticCall|Expr\New_ $call, string $site): array
    {
        $method = $call instanceof Expr\StaticCall && $call->name instanceof Node\Identifier
            ? $call->name->toString()
            : 'new';
        $class = $call->class instanceof Node\Name ? $call->class->toString() : '';

        return ['line' => $call->getStartLine(), 'site' => $site, 'class' => $class, 'method' => $method];
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a child made by hand is found and one made through its parent is not', ['tests/Fixtures/ChildConstructors'], [['line' => 18, 'site' => 'Tests\Fixtures\ChildConstructors\Commands\WriteNoteHandler', 'class' => 'Tests\Fixtures\ChildConstructors\Models\Note', 'method' => 'write'], ['line' => 21, 'site' => 'Tests\Fixtures\ChildConstructors\Commands\WriteNoteHandler', 'class' => 'Tests\Fixtures\ChildConstructors\Models\NoteLine', 'method' => 'create'], ['line' => 22, 'site' => 'Tests\Fixtures\ChildConstructors\Commands\WriteNoteHandler', 'class' => 'Tests\Fixtures\ChildConstructors\Models\NoteLine', 'method' => 'new'], ['line' => 24, 'site' => 'Tests\Fixtures\ChildConstructors\Commands\WriteNoteHandler', 'class' => 'Tests\Fixtures\ChildConstructors\Models\NoteLine', 'method' => 'lengthOf']]), new FixtureCase('no code makes a child outside its parent', ['tests/Fixtures/ChildConstructors'], [['line' => 18, 'site' => 'Tests\Fixtures\ChildConstructors\Commands\WriteNoteHandler', 'class' => 'Tests\Fixtures\ChildConstructors\Models\Note', 'method' => 'write'], ['line' => 21, 'site' => 'Tests\Fixtures\ChildConstructors\Commands\WriteNoteHandler', 'class' => 'Tests\Fixtures\ChildConstructors\Models\NoteLine', 'method' => 'create'], ['line' => 22, 'site' => 'Tests\Fixtures\ChildConstructors\Commands\WriteNoteHandler', 'class' => 'Tests\Fixtures\ChildConstructors\Models\NoteLine', 'method' => 'new'], ['line' => 24, 'site' => 'Tests\Fixtures\ChildConstructors\Commands\WriteNoteHandler', 'class' => 'Tests\Fixtures\ChildConstructors\Models\NoteLine', 'method' => 'lengthOf']])];
    }
}
