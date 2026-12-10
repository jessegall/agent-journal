<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The result type faults of a file's commands and handlers: a command that declares no result type in its extends
 * tag, a declared result that holds null beside a value, and a handler whose handle() may return null instead of an
 * Option.
 *
 * @extends ArchitectureValidator<array{line: int, fault: string}>
 */
final readonly class CommandResultTypeScan extends ArchitectureValidator
{
    public const string UNDECLARED = 'declares no result type: add @extends <Base>Command<TResult>';

    public const string NULLABLE_RESULT = 'declares a result that holds null: declare the value and return an Option';

    public const string NULLABLE_HANDLER = 'handle() may return null: return an Option of the value';

    public function key(): string
    {
        return 'command-result-types-1';
    }

    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            array_push($found, ...self::faultsOf($class));
        }

        return $found;
    }

    /**
     * @return list<array{line: int, fault: string}>
     */
    private static function faultsOf(Class_ $class): array
    {
        $name = $class->name?->toString() ?? '';

        if (str_ends_with($name, 'Handler')) {
            return self::handlerFaults($class);
        }

        if (! str_ends_with($name, 'Command') || $class->isAbstract() || ! self::isBusCommand($class)) {
            return [];
        }

        $comment = $class->getDocComment()?->getText() ?? '';

        if (self::regexMatch('/@extends\s+\w*Command<(.+)>/', $comment, $tag) !== 1) {
            return [['line' => $class->getStartLine(), 'fault' => self::UNDECLARED]];
        }

        $types = array_map(trim(...), explode('|', $tag[1]));
        $holdsNull = count($types) > 1 && in_array('null', $types, true);

        return $holdsNull ? [['line' => $class->getStartLine(), 'fault' => self::NULLABLE_RESULT]] : [];
    }

    /**
     * @return list<array{line: int, fault: string}>
     */
    private static function handlerFaults(Class_ $class): array
    {
        $handle = $class->getMethod('handle');

        if (! $handle instanceof ClassMethod || ! self::canReturnNull($handle->returnType)) {
            return [];
        }

        return [['line' => $handle->getStartLine(), 'fault' => self::NULLABLE_HANDLER]];
    }

    private static function canReturnNull(Node|null $type = null): bool
    {
        if ($type instanceof Node\NullableType) {
            return true;
        }

        if (! $type instanceof Node\UnionType) {
            return false;
        }

        return array_any($type->types, self::isNull(...));
    }

    private static function isNull(Node $type): bool
    {
        return $type instanceof Node\Identifier && $type->toLowerString() === 'null';
    }

    /**
     * A class that extends Command or a domain's base command, never a console command.
     */
    private static function isBusCommand(Class_ $class): bool
    {
        $parent = $class->extends?->toString() ?? '';

        return str_ends_with($parent, 'Command') && ! str_starts_with($parent, 'Illuminate\\');
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('an undeclared result a nullable result and a nullable handler are found', ['tests/Fixtures/CommandResultTypes'], [['line' => 14, 'fault' => 'declares a result that holds null: declare the value and return an Option'], ['line' => 12, 'fault' => 'handle() may return null: return an Option of the value'], ['line' => 9, 'fault' => 'declares no result type: add @extends <Base>Command<TResult>']]), new FixtureCase('every command declares a result that holds no null', ['tests/Fixtures/CommandResultTypes'], [['line' => 14, 'fault' => 'declares a result that holds null: declare the value and return an Option'], ['line' => 12, 'fault' => 'handle() may return null: return an Option of the value'], ['line' => 9, 'fault' => 'declares no result type: add @extends <Base>Command<TResult>']])];
    }
}
