<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * An architecture test asks a validator for its findings and asserts them; it never reads files, parses, reflects,
 * walks a tree, runs a process or matches a pattern over code itself. Each finding is "line<TAB>what the test does".
 *
 * @extends CodeValidator<string>
 */
final readonly class ArchitectureTestValidator extends CodeValidator
{
    /**
     * Functions that read or list files, tokenise code or run a process.
     */
    private const array JUDGING_FUNCTIONS = [
        'file_get_contents',
        'file',
        'glob',
        'scandir',
        'opendir',
        'token_get_all',
        'shell_exec',
        'exec',
        'system',
        'passthru',
        'proc_open',
    ];

    /**
     * Classes, by short name, whose static calls read files, parse, reflect or run a process.
     */
    private const array JUDGING_STATIC_CLASSES = [
        'Reflector',
        'DomainFileReader',
        'ScanCache',
        'ParsedTreeCache',
        'PhpToken',
        'Finder',
        'Process',
    ];

    /**
     * Classes, by short name, a test may not make.
     */
    private const array JUDGING_NEW_CLASSES = [
        'ReflectionClass',
        'ReflectionMethod',
        'ReflectionProperty',
        'ReflectionFunction',
        'ReflectionEnum',
        'ReflectionObject',
        'ReflectionNamedType',
        'ReflectionParameter',
        'Finder',
        'Process',
        'ParserFactory',
        'NodeFinder',
        'NodeTraverser',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'architecture-test:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return ['*Test.php'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [base_path('tests/Architecture')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (str_contains($file->path, 'tests/Architecture/Fixtures/')) {
            return [];
        }

        $judging = NodeIndex::findOfTypes(
            $file->statements,
            [Node\Expr\FuncCall::class, Node\Expr\StaticCall::class, Node\Expr\New_::class],
            self::isJudging(...),
        );

        return array_map(self::findingOf(...), $judging);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'An architecture test only asks a validator for its findings: move the judging into a validator.';
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isJudging(Node $node): bool
    {
        return match (true) {
            $node instanceof FuncCall && $node->name instanceof Name => self::isJudgingFunction($node->name),
            $node instanceof StaticCall && $node->class instanceof Name => self::isJudgingStatic($node),
            $node instanceof New_ && $node->class instanceof Name => in_array(
                self::shortNameOf($node->class),
                self::JUDGING_NEW_CLASSES,
                true,
            ),
            default => false,
        };
    }

    /**
     * @param  Name  $name
     * @return bool
     */
    private static function isJudgingFunction(Name $name): bool
    {
        $function = strtolower(self::shortNameOf($name));

        return str_starts_with($function, 'preg_') || in_array($function, self::JUDGING_FUNCTIONS, true);
    }

    /**
     * Whether the static call judges code: a listed class, or ParsedFile reading a path or code that is not an excerpt.
     */
    private static function isJudgingStatic(StaticCall $call): bool
    {
        $class = $call->class instanceof Name ? self::shortNameOf($call->class) : '';
        $method = $call->name instanceof Node\Identifier ? $call->name->toString() : '';

        if ($class === 'ParsedFile') {
            return $method === 'fromPath' || ($method === 'fromCode' && ! self::isExcerpt($call));
        }

        return in_array($class, self::JUDGING_STATIC_CLASSES, true);
    }

    /**
     * Whether the code handed to fromCode is a literal text, the excerpt a fixture test parses.
     */
    private static function isExcerpt(StaticCall $call): bool
    {
        $code = $call->args[1]->value ?? null;

        return $code instanceof String_;
    }

    /**
     * @param  Name  $name
     * @return string
     */
    private static function shortNameOf(Name $name): string
    {
        $segments = explode('\\', $name->toString());

        return end($segments);
    }

    /**
     * @param  Node  $node
     * @return string
     */
    private static function findingOf(Node $node): string
    {
        return $node->getStartLine()."\t".self::describe($node);
    }

    /**
     * @param  Node  $node
     * @return string
     */
    private static function describe(Node $node): string
    {
        return match (true) {
            $node instanceof FuncCall && $node->name instanceof Name => self::shortNameOf($node->name).'()',
            $node instanceof StaticCall && $node->class instanceof Name => self::shortNameOf($node->class).'::',
            $node instanceof New_ && $node->class instanceof Name => 'new '.self::shortNameOf($node->class),
            default => $node->getType(),
        };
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
                    new FixtureCase('every architecture test asks a validator', ['tests/Fixtures/ArchitectureTestsThroughValidators'], []),
                    new FixtureCase('a test that reads and parses is found and one that asks a validator is not', ['tests/Fixtures/ArchitectureTestsThroughValidators'], []),
                ];
            }
        };
    }
}
