<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Do_;
use PhpParser\Node\Stmt\For_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\While_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DependentFileScan;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\ScanCache\ParsedTreeCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The places an architecture test does the costly part of reading the project's code itself instead of through
 * ScanCache: it builds a parser past the shared trees, or parses or tokenizes file after file in a loop or a callback.
 *
 * @extends CodeValidator<array{line: int, read: string}>
 */
final readonly class CodeReadScan extends CodeValidator
{
    /**
     * PHP's functions that tokenize PHP: a scan when they run file after file.
     */
    private const array TOKENIZING_FUNCTIONS = ['token_get_all'];

    /**
     * The classes that build a parser past the shared trees, wherever they are used.
     */
    private const array PARSER_CLASSES = ['PhpParser\ParserFactory'];

    /**
     * The classes that parse or tokenize one file: a scan when they run file after file, unless they read code
     * written in the test itself.
     */
    private const array FILE_PARSING_CLASSES = ['PhpToken', ParsedFile::class, ParsedTreeCache::class];

    /**
     * The parsed file's static questions, which read no file or read each file once a process for every rule.
     */
    private const array TYPE_QUESTIONS = [
        'reflectionOf',
        'isLoadable',
        'isExistingClass',
        'matchesType',
        'extendsType',
        'textOf',
        'filesMatching',
    ];

    /**
     * The interfaces of a scan ScanCache runs on a file whose findings it does not keep yet.
     */
    private const array SCAN_INTERFACES = [FileScan::class, DependentFileScan::class];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'code-reads-8';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $reads = NodeIndex::findOfTypes(
            $file->statements,
            [Node\Expr\FuncCall::class, Node\Expr\New_::class, Node\Expr\StaticCall::class],
            self::readsCode(...),
        );
        $uncached = array_filter($reads, self::isOutsideFileScan(...));

        return array_values(array_map(self::findingAt(...), $uncached));
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function readsCode(Node $node): bool
    {
        if ($node instanceof FuncCall && $node->name instanceof Name) {
            return self::isReadingFunction($node);
        }

        if (($node instanceof New_ || $node instanceof StaticCall) && $node->class instanceof Name) {
            return self::isReadingClass($node);
        }

        return false;
    }

    /**
     * @param  FuncCall  $call
     * @return bool
     */
    private static function isReadingFunction(FuncCall $call): bool
    {
        $name = strtolower(self::functionName($call));

        return in_array($name, self::TOKENIZING_FUNCTIONS, true) && self::isRepeated($call);
    }

    /**
     * @param  New_|StaticCall  $use
     * @return bool
     */
    private static function isReadingClass(New_|StaticCall $use): bool
    {
        $class = self::className($use);

        if (in_array($class, self::PARSER_CLASSES, true)) {
            return true;
        }

        $isParsingFiles = in_array($class, self::FILE_PARSING_CLASSES, true) && self::isFileReading($use);

        return $isParsingFiles && self::isRepeated($use) && ! self::parsesWrittenCode($use);
    }

    /**
     * Whether the use reads code: making one, or a static call that is not one of the parsed file's type questions,
     * which answer from loaded classes without reading a file.
     */
    private static function isFileReading(New_|StaticCall $use): bool
    {
        if (! $use instanceof StaticCall || ! $use->name instanceof Node\Identifier) {
            return true;
        }

        return ! in_array($use->name->toString(), self::TYPE_QUESTIONS, true);
    }

    /**
     * Whether the call runs inside a loop or a callback, so once for each of many files.
     */
    private static function isRepeated(Node $call): bool
    {
        $child = $call;
        $node = $call->getAttribute('parent');

        while ($node instanceof Node && ! $node instanceof Class_) {
            if (self::isRepeating($node) && ! self::isListOfLoop($child, $node)) {
                return true;
            }

            $child = $node;
            $node = $node->getAttribute('parent');
        }

        return false;
    }

    /**
     * Whether the node is the list a foreach goes through, which is worked out once before the loop runs.
     */
    private static function isListOfLoop(Node $child, Node $loop): bool
    {
        return $loop instanceof Foreach_ && $loop->expr === $child;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isRepeating(Node $node): bool
    {
        $isLoop = $node instanceof Foreach_ || $node instanceof For_ || $node instanceof While_ || $node instanceof Do_;

        return $isLoop || $node instanceof Closure || $node instanceof ArrowFunction;
    }

    /**
     * Whether the call parses code the test writes itself, given as a string, not read from a file.
     */
    private static function parsesWrittenCode(New_|StaticCall $use): bool
    {
        $arguments = $use->getArgs();
        $code = $arguments[1]->value ?? null;

        return $code instanceof String_ || $code instanceof InterpolatedString;
    }

    /**
     * A FileScan reads and parses only for ScanCache, on a file whose findings are not kept yet.
     */
    private static function isOutsideFileScan(Node $read): bool
    {
        $node = $read;

        while ($node instanceof Node && ! $node instanceof Class_) {
            $node = $node->getAttribute('parent');
        }

        if (! $node instanceof Class_) {
            return true;
        }

        $interfaces = array_map(self::nameText(...), $node->implements);

        return array_intersect($interfaces, self::SCAN_INTERFACES) === [];
    }

    /**
     * @param  Name  $name
     * @return string
     */
    private static function nameText(Name $name): string
    {
        return $name->toString();
    }

    /**
     * @param  FuncCall  $call
     * @return string
     */
    private static function functionName(FuncCall $call): string
    {
        if ($call->name instanceof Name) {
            return $call->name->getLast();
        }

        return '';
    }

    /**
     * @param  New_|StaticCall  $use
     * @return string
     */
    private static function className(New_|StaticCall $use): string
    {
        if ($use->class instanceof Name) {
            return $use->class->toString();
        }

        return '';
    }

    /**
     * @param  Node  $read
     * @return array{line: int, read: string}
     */
    private static function findingAt(Node $read): array
    {
        return [
            'line' => $read->getStartLine(),
            'read' => self::nameOf($read),
        ];
    }

    /**
     * @param  Node  $read
     * @return string
     */
    private static function nameOf(Node $read): string
    {
        if ($read instanceof FuncCall) {
            return self::functionName($read);
        }

        if ($read instanceof New_ || $read instanceof StaticCall) {
            $class = self::className($read);

            return substr($class, (int) strrpos('\\'.$class, '\\'));
        }

        return $read->getType();
    }

    // ----------[ Tests ]----------

    /**
     * An architecture test reads the project's code only through ScanCache and a FileScan, so a run parses each changed
     * file once and every unchanged file comes from the cache: it never parses, opens or lists files, or runs a program.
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
                    new FixtureCase('every architecture test reads the code through the scan cache', ['tests/Fixtures/ArchitectureCodeReads'], [
                        [
                            'line' => 17,
                            'read' => 'ParserFactory',
                        ],
                        [
                            'line' => 20,
                            'read' => 'token_get_all',
                        ],
                        [
                            'line' => 21,
                            'read' => 'ParsedFile',
                        ],
                    ]),
                    new FixtureCase('a parser and a parse or tokenizing per file are listed and cheap reads are not', ['tests/Fixtures/ArchitectureCodeReads'], [
                        [
                            'line' => 17,
                            'read' => 'ParserFactory',
                        ],
                        [
                            'line' => 20,
                            'read' => 'token_get_all',
                        ],
                        [
                            'line' => 21,
                            'read' => 'ParsedFile',
                        ],
                    ]),
                ];
            }

            private const string FIXTURE = 'tests/Fixtures/ArchitectureCodeReads';

            #[TimeLimit(seconds: 10, reason: 'It parses every file of tests/Architecture.')]
            public function test_every_architecture_test_reads_the_code_through_the_scan_cache(): void
            {
                $readsByFile = $this->readsIn(base_path('tests/Architecture'));

                $this->assertNoResults(array_filter($readsByFile));
            }

            public function test_a_parser_and_a_parse_or_tokenizing_per_file_are_listed_and_cheap_reads_are_not(): void
            {
                $reads = $this->readsIn(base_path(self::FIXTURE));

                $actual = $reads[base_path(self::FIXTURE.'/RawReadingTest.php')];

                $this->assertSame([
                    [
                        'line' => 17,
                        'read' => 'ParserFactory',
                    ],
                    [
                        'line' => 20,
                        'read' => 'token_get_all',
                    ],
                    [
                        'line' => 21,
                        'read' => 'ParsedFile',
                    ],
                ], $actual);

                $this->assertSame([], $reads[base_path(self::FIXTURE.'/CachedReadingTest.php')]);
            }

            /**
             * @param  string  $folder
             * @return array<string, list<array{line: int, read: string}>>
             */
            private function readsIn(string $folder): array
            {
                return CodeValidatorRegistry::findingsInFolders(CodeReadScan::class, [$folder]);
            }
        };
    }
}
