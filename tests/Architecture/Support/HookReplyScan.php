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
 * Where a class makes a hook answer, read from the syntax tree: a decision built (Decision::allow, deny, rewrite or
 * delegate), or a message line, context line or hook answer made. Each finding is "<line> <class> <what>"; the test
 * then refuses each class that is no HookDecider.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class HookReplyScan extends ArchitectureValidator
{
    private const array DECISIONS = ['allow', 'deny', 'rewrite', 'delegate'];

    private const array REPLY_PIECES = ['MessageLine', 'ContextLine', 'HookAnswer'];

    public function key(): string
    {
        return 'hook-answers-2';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\ClassLike::class) as $class) {
            $name = (string) $class->namespacedName?->toString();

            foreach (NodeIndex::find($class->stmts, fn (Node $node) => self::madeReply($node) !== null) as $node) {
                $results[] = "{$node->getStartLine()} {$name} ".self::madeReply($node);
            }
        }

        return $results;
    }

    private static function madeReply(Node $node): string|null
    {
        if (
            $node instanceof Expr\StaticCall
            && $node->class instanceof Node\Name
            && $node->class->getLast() === 'StateReplyDecision'
            && $node->name instanceof Node\Identifier
            && in_array($node->name->toString(), self::DECISIONS, true)
        ) {
            return "builds Decision::{$node->name->toString()}";
        }

        if ($node instanceof Expr\New_ && $node->class instanceof Node\Name) {
            $made = $node->class->getLast();

            return in_array($made, self::REPLY_PIECES, true) ? "makes a {$made}" : null;
        }

        return null;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a class that makes a reply without being a responder is named', ['tests/Fixtures/HookResponders/UndeclaredResponder.php', 'tests/Fixtures/HookResponders'], ['17 Tests\Fixtures\HookResponders\UndeclaredResponder builds Decision::deny', '20 Tests\Fixtures\HookResponders\DeclaredResponder makes a MessageLine', '20 Tests\Fixtures\HookResponders\RequiresResponder builds Decision::deny'])];
    }
}
