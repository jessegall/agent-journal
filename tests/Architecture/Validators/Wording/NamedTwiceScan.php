<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The chains that make a record under a name and read it back by the same name at once: a call x('A', ...) followed
 * directly by xCalled('A'), each with its line, the naming action word and the name. A reader after other steps reads the
 * record as those steps left it, which a create action word cannot give, so it passes.
 *
 * @extends CodeValidator<array{line: int, verb: string, name: string}>
 */
final readonly class NamedTwiceScan extends CodeValidator
{
    /**
     * The reader suffix.
     */
    private const string READER_SUFFIX = 'Called';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'named-twice-3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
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
                $found[] = [
                    'line' => $reader->getStartLine(),
                    'verb' => $verb,
                    'name' => $name,
                ];
            }
        }

        return $found;
    }

    /**
     * @param  string  $method
     * @param  Expr\MethodCall  $call
     * @return bool
     */
    private static function isReader(string $method, Expr\MethodCall $call): bool
    {
        return str_ends_with($method, self::READER_SUFFIX)
            && strlen($method) > strlen(self::READER_SUFFIX)
            && self::firstLiteral($call) !== '';
    }

    /**
     * Whether the call just before the reader is the naming action word with the same first literal.
     */
    private static function isMadeJustBefore(Expr $before, string $verb, string $name): bool
    {
        return $before instanceof Expr\MethodCall
            && $before->name instanceof Node\Identifier
            && $before->name->toString() === $verb
            && self::firstLiteral($before) === $name;
    }

    /**
     * @param  Expr\MethodCall  $call
     * @return string
     */
    private static function firstLiteral(Expr\MethodCall $call): string
    {
        // A first-class callable such as $this->make(...) holds no arguments to read.
        $first = $call->isPartialFunctionApplication() ? null : ($call->getArgs()[0] ?? null);

        if ($first !== null && $first->value instanceof String_) {
            return $first->value->value;
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('no test names a record twice to make and read it', ['tests/Fixtures/Architecture/NamedTwice/NamedTwiceChain.php'], [[
                        'line' => 17,
                        'verb' => 'task',
                        'name' => 'Ship',
                    ]]),
                    new FixtureCase('the scan finds a name read back at once and passes the others', ['tests/Fixtures/Architecture/NamedTwice/NamedTwiceChain.php'], [[
                        'line' => 17,
                        'verb' => 'task',
                        'name' => 'Ship',
                    ]]),
                ];
            }
        };
    }
}
