<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Expression;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The child commands a command handler yields as a bare statement, so their reply is never used, in a handler that
 * does not declare Atomic: each with its line, the handler and the command.
 *
 * @extends ArchitectureValidator<array{line: int, handler: string, command: string}>
 */
final readonly class UnusedChildReplyScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'unused-child-reply-1';
    }

    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (! self::isUnmarkedHandler($class)) {
                continue;
            }

            foreach (NodeIndex::findInstanceOf($class->stmts, Expression::class) as $statement) {
                $command = self::yieldedCommandOf($statement);

                if ($command !== null) {
                    $found[] = [
                        'line' => $statement->getStartLine(),
                        'handler' => $class->namespacedName?->toString() ?? '',
                        'command' => $command,
                    ];
                }
            }
        }

        return $found;
    }

    private static function isUnmarkedHandler(Class_ $class): bool
    {
        $implements = array_map(fn (Node\Name $name) => $name->toString(), $class->implements);
        $attrs = array_merge(...array_map(fn (Node\AttributeGroup $group) => $group->attrs, $class->attrGroups));
        $attributes = array_map(
            fn (Node\Attribute $attribute) => $attribute->name->toString(),
            $attrs,
        );

        return in_array(CommandHandler::class, $implements, true) && ! in_array(Atomic::class, $attributes, true);
    }

    /**
     * The command a bare yield statement makes, by its class name; none for any other statement.
     */
    private static function yieldedCommandOf(Expression $statement): string|null
    {
        $yielded = $statement->expr instanceof Yield_ ? $statement->expr->value : null;
        $class = $yielded instanceof New_ && $yielded->class instanceof Node\Name ? $yielded->class->toString() : '';

        return str_ends_with($class, 'Command') ? $class : null;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('no handler yields a child whose reply it never uses', ['tests/Fixtures/HandlerAnswerType'], [['line' => 14, 'handler' => 'Tests\Fixtures\HandlerAnswerType\UnusedDrawHandler', 'command' => 'Tests\Fixtures\HandlerAnswerType\DrawCardCommand']]), new FixtureCase('only an unused reply of an unmarked handler is found', ['tests/Fixtures/HandlerAnswerType'], [['line' => 14, 'handler' => 'Tests\Fixtures\HandlerAnswerType\UnusedDrawHandler', 'command' => 'Tests\Fixtures\HandlerAnswerType\DrawCardCommand']])];
    }
}
