<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Every X::fromString($object->property) call: what StringValueWrapTest reads to find a property that should hold its
 * value object through a cast instead of being wrapped where it is read.
 *
 * @extends ArchitectureValidator<array{line: int, class: string}>
 */
final readonly class StringValueWrapScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'string-value-wraps-2';
    }

    public function collect(ParsedFile $file): array
    {
        $calls = NodeIndex::findInstanceOf($file->statements, StaticCall::class);
        $wraps = array_filter($calls, self::wrapsProperty(...));

        return array_values(array_map(self::findingOf(...), $wraps));
    }

    private static function wrapsProperty(StaticCall $call): bool
    {
        if ($call->isFirstClassCallable()) {
            return false;
        }

        $isFromString = $call->name instanceof Identifier && $call->name->toString() === 'fromString';
        $argument = $call->getArgs()[0]->value ?? null;
        $isProperty = $argument instanceof PropertyFetch || $argument instanceof NullsafePropertyFetch;

        return $isFromString && $isProperty && $call->class instanceof Name;
    }

    /**
     * @return array{line: int, class: string}
     */
    private static function findingOf(StaticCall $call): array
    {
        $class = $call->class instanceof Name ? $call->class->toString() : '';

        return ['line' => $call->getStartLine(), 'class' => $class];
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a property wrapped in its string value is found and plain text is not', ['tests/Fixtures/StringValueWraps'], [['line' => 16, 'class' => 'Tests\Fixtures\StringValueWraps\NoteKey']]), new FixtureCase('no caller wraps a property in its string value', ['tests/Fixtures/StringValueWraps'], [['line' => 16, 'class' => 'Tests\Fixtures\StringValueWraps\NoteKey']])];
    }
}
