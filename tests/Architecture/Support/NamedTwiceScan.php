<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The chains that make a record under a name and read it back by the same name at once: a call x('A', ...) followed
 * directly by xCalled('A'), each with its line, the naming verb and the name. A reader after other steps reads the
 * record as those steps left it, which a create verb cannot give, so it passes.
 *
 * @extends ArchitectureValidator<array{line: int, verb: string, name: string}>
 */
final readonly class NamedTwiceScan extends ArchitectureValidator
{
    private const string READER_SUFFIX = 'Called';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'named-twice-3';
    }

    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Expr\MethodCall::class) as $reader) {
            $method = $reader->name;

            if (! $method instanceof Node\Identifier || ! self::isReader($method->toString(), $reader)) {
                continue;
            }

            $name = self::firstLiteral($reader);
            $verb = substr($method->toString(), 0, -strlen(self::READER_SUFFIX));

            if (self::isMadeJustBefore($reader->var, $verb, $name)) {
                $found[] = ['line' => $reader->getStartLine(), 'verb' => $verb, 'name' => $name];
            }
        }

        return $found;
    }

    private static function isReader(string $method, Expr\MethodCall $call): bool
    {
        return str_ends_with($method, self::READER_SUFFIX)
            && strlen($method) > strlen(self::READER_SUFFIX)
            && self::firstLiteral($call) !== '';
    }

    /**
     * Whether the call just before the reader is the naming verb with the same first literal.
     */
    private static function isMadeJustBefore(Expr $before, string $verb, string $name): bool
    {
        return $before instanceof Expr\MethodCall
            && $before->name instanceof Node\Identifier
            && $before->name->toString() === $verb
            && self::firstLiteral($before) === $name;
    }

    private static function firstLiteral(Expr\MethodCall $call): string
    {
        // A first-class callable such as $this->make(...) holds no arguments to read.
        $first = $call->isFirstClassCallable() ? null : ($call->getArgs()[0] ?? null);

        return $first !== null && $first->value instanceof String_ ? $first->value->value : '';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                return [new FixtureCase('no test names a record twice to make and read it', ['tests/Deprecated/Fixtures/Architecture/NamedTwice/NamedTwiceChain.php'], [['line' => 17, 'verb' => 'task', 'name' => 'Ship']]), new FixtureCase('the scan finds a name read back at once and passes the others', ['tests/Deprecated/Fixtures/Architecture/NamedTwice/NamedTwiceChain.php'], [['line' => 17, 'verb' => 'task', 'name' => 'Ship']])];
            }
        };
    }
}
