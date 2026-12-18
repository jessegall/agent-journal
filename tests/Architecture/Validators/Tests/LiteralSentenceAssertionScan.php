<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PHPUnit\Framework\Assert;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\TestCase;
use Tests\Architecture\Validators\Tests;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each assertion of a test that takes a literal sentence, a string literal with white space between two words, as
 * one of its own arguments, values put into it included: its line and the sentence. The assert verbs of the test
 * journal and its fixture objects are left out: they take the names and values the test itself arranged.
 *
 * @extends CodeValidator<array{line: int, sentence: string}>
 */
final readonly class LiteralSentenceAssertionScan extends CodeValidator
{
    /**
     * Wording: two or more words in letters and the marks of a sentence, starting with a capitalised word, never a
     * command, a keyword in capitals, a path, a pattern or a program's output.
     */
    private const string PROSE = '/^\p{Lu}(?=\p{Ll}|\s)[\p{L}\p{N}.,!?:;\'"()’]*(?:\s+[\p{L}\p{N}.,!?:;\'"()’]+)+$/u';

    /**
     * A placeholder of a script or a template in a quoted text, such as {hook.tool}, read as any value.
     */
    private const string PLACEHOLDER = '/\\\\\{[^}]*?\\\\\}/';

    /**
     * Where a longer text, such as a script a test runs, splits into the lines and quoted texts it holds.
     */
    private const string FRAGMENT_EDGE = '/["\n]/';

    /**
     * The word a value put into a literal text is read as.
     */
    private const string VALUE = 'value';

    /**
     * The class of the page Inertia's testing support method hands an assertion closure.
     */
    private const string INERTIA_PAGE = 'AssertableInertia';

    /**
     * The page assertions that compare a prop with a value.
     */
    private const array PAGE_WHERES = [
        'where',
        'whereAll',
        'whereContains',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'literal-sentence-assertions-8';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $results = [];
        $arranged = self::arrangedTextsOf($file->statements);

        foreach (NodeIndex::findInstanceOf($file->statements, Node\Stmt\ClassMethod::class) as $method) {
            $results = [
                ...$results,
                ...self::findingsIn($method),
            ];
        }

        return array_values(array_filter($results, static fn (array $finding): bool => ! self::isArranged($finding['sentence'], $arranged)));
    }

    /**
     * The literal texts the file writes outside every assertion, such as the values a test seeds or the script it
     * runs, which an assertion may compare as the test's own data.
     *
     * @param  array<Node>  $statements
     * @return list<string>
     */
    private static function arrangedTextsOf(array $statements): array
    {
        $inAssertions = [];

        $assertedLocals = [];

        foreach (self::assertionCallsOf($statements) as $call) {
            foreach (NodeIndex::find($call->args, self::isLiteral(...)) as $literal) {
                $inAssertions[spl_object_id($literal)] = true;
            }

            foreach (array_filter($call->args, static fn (Node $argument): bool => $argument instanceof Node\Arg) as $argument) {
                $assertedLocals = [
                    ...$assertedLocals,
                    ...self::comparedLocalsOf($argument->value),
                ];
            }
        }

        foreach (NodeIndex::findInstanceOf($statements, Expr\Assign::class) as $assign) {
            if ($assign->var instanceof Expr\Variable && in_array($assign->var->name, $assertedLocals, true)) {
                $inAssertions[spl_object_id($assign->expr)] = true;
            }
        }

        $arranged = [];

        foreach (NodeIndex::findInstanceOf($statements, Expr::class) as $literal) {
            $text = self::isLiteral($literal) ? self::literalTextOf($literal) : null;

            if ($text !== null && ! isset($inAssertions[spl_object_id($literal)])) {
                $arranged = [
                    ...$arranged,
                    $text,
                    ...self::regexSplit(self::FRAGMENT_EDGE, $text),
                ];
            }
        }

        return $arranged;
    }

    /**
     * The locals an expected value compares: itself, or one in a list, a construction or a static call, at any depth.
     *
     * @param  Expr  $value
     * @return list<string>
     */
    private static function comparedLocalsOf(Expr $value): array
    {
        if ($value instanceof Expr\Variable && is_string($value->name)) {
            return [
                $value->name,
            ];
        }

        $pieces = match (true) {
            $value instanceof Expr\Array_ => array_map(static fn (Node\ArrayItem $item) => $item->value, $value->items),
            $value instanceof Expr\New_, $value instanceof Expr\StaticCall && ! $value->isPartialFunctionApplication() => array_map(static fn (Node\Arg $argument) => $argument->value, $value->getArgs()),
            default => [],
        };

        return array_merge([], ...array_map(self::comparedLocalsOf(...), array_values($pieces)));
    }

    /**
     * The calls of the statements that assert: an assert action word, or a where of a page.
     *
     * @param  array<Node>  $statements
     * @return list<Expr\MethodCall|Expr\StaticCall>
     */
    private static function assertionCallsOf(array $statements): array
    {
        $calls = [
            ...NodeIndex::findInstanceOf($statements, Expr\MethodCall::class),
            ...NodeIndex::findInstanceOf($statements, Expr\StaticCall::class),
        ];

        return array_values(array_filter($calls, self::isAssertingCall(...)));
    }

    /**
     * Whether the call asserts: an assert action word, or a where that compares a prop.
     */
    private static function isAssertingCall(Expr\MethodCall|Expr\StaticCall $call): bool
    {
        $name = $call->name instanceof Node\Identifier ? $call->name->toString() : '';

        return self::isAssertion($call) || in_array($name, self::PAGE_WHERES, true);
    }

    /**
     * Whether the node writes a literal text: a string, one with values put into it, or such texts joined.
     */
    private static function isLiteral(Node $node): bool
    {
        return $node instanceof String_ || $node instanceof InterpolatedString || $node instanceof Expr\BinaryOp\Concat;
    }

    /**
     * Whether the sentence is one of the test's own texts: part of a text it writes elsewhere, or that text with its
     * values filled in.
     *
     * @param  string  $sentence
     * @param  list<string>  $arranged
     * @return bool
     */
    private static function isArranged(string $sentence, array $arranged): bool
    {
        foreach ($arranged as $text) {
            $quoted = str_replace(self::VALUE, '.+', preg_quote($text, '/'));
            $pattern = '/^'.self::regexReplace(self::PLACEHOLDER, '.+', $quoted).'$/su';

            if (str_contains($text, $sentence) || self::regexMatch($pattern, $sentence) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * The sentences the assertions of one method compare, with the sentences its locals hold and the Inertia pages
     * its closures assert on.
     *
     * @param  Node\Stmt\ClassMethod  $method
     * @return list<array{line: int, sentence: string}>
     */
    private static function findingsIn(Node\Stmt\ClassMethod $method): array
    {
        $statements = $method->stmts ?? [];

        $calls = [
            ...NodeIndex::findInstanceOf($statements, Expr\MethodCall::class),
            ...NodeIndex::findInstanceOf($statements, Expr\StaticCall::class),
        ];

        usort($calls, fn (Node $first, Node $second) => $first->getStartFilePos() <=> $second->getStartFilePos());

        $locals = self::sentenceLocalsOf($statements);
        $pages = self::inertiaPagesOf($statements);
        $results = [];

        foreach ($calls as $call) {
            $isPageWhere = $call instanceof Expr\MethodCall && self::isPageWhere($call, $pages);

            if (! $isPageWhere && ! self::isAssertion($call)) {
                continue;
            }

            foreach (self::sentencesOf($call, $locals) as $sentence) {
                $results[] = [
                    'line' => $call->getStartLine(),
                    'sentence' => $sentence,
                ];
            }
        }

        return $results;
    }

    /**
     * The literal text each local of the statements is given, by the local's name.
     *
     * @param  array<Node>  $statements
     * @return array<string, string>
     */
    private static function sentenceLocalsOf(array $statements): array
    {
        $locals = [];

        foreach (NodeIndex::findInstanceOf($statements, Expr\Assign::class) as $assign) {
            $text = self::literalTextOf($assign->expr);

            if ($assign->var instanceof Expr\Variable && is_string($assign->var->name) && $text !== null) {
                $locals[$assign->var->name] = $text;
            }
        }

        return $locals;
    }

    /**
     * The names of the closure parameters that stand for an Inertia page under test.
     *
     * @param  array<Node>  $statements
     * @return list<string>
     */
    private static function inertiaPagesOf(array $statements): array
    {
        $pages = [];

        foreach (NodeIndex::findInstanceOf($statements, Node\Param::class) as $parameter) {
            $isPage = $parameter->type instanceof Node\Name && $parameter->type->getLast() === self::INERTIA_PAGE;

            if ($isPage && $parameter->var instanceof Expr\Variable && is_string($parameter->var->name)) {
                $pages[] = $parameter->var->name;
            }
        }

        return $pages;
    }

    /**
     * Whether the call is a where of Inertia's page assertions, made on one of the pages.
     *
     * @param  Expr\MethodCall  $call
     * @param  list<string>  $pages
     * @return bool
     */
    private static function isPageWhere(Expr\MethodCall $call, array $pages): bool
    {
        $isWhere = $call->name instanceof Node\Identifier && in_array($call->name->toString(), self::PAGE_WHERES, true);
        $root = $call->var;

        while ($root instanceof Expr\MethodCall) {
            $root = $root->var;
        }

        return $isWhere && $root instanceof Expr\Variable && in_array($root->name, $pages, true);
    }

    /**
     * @param  Expr\MethodCall|Expr\StaticCall  $node
     * @return bool
     */
    private static function isAssertion(Expr\MethodCall|Expr\StaticCall $node): bool
    {
        return $node->name instanceof Node\Identifier
            && self::regexMatch('/^(assert|expectExceptionMessage)/', $node->name->toString()) === 1
            && ! in_array($node->name->toString(), self::fixtureAssertions(), true);
    }

    /**
     * The assert verbs the test journal and the fixture objects declare, PHPUnit's own left out.
     *
     * @return list<string>
     */
    private static function fixtureAssertions(): array
    {
        static $names = null;

        if ($names !== null) {
            return $names;
        }

        $files = [
            ...(ParsedFile::filesMatching(base_path('tests/Support/Seeding/*.php'))),
            ...(ParsedFile::filesMatching(base_path('domain/*/tests/Fixtures/*FixtureCatalogue.php'))),
        ];

        $declared = [];

        foreach ($files as $file) {
            self::regexMatchAll('/public function (assert\w+)\(/', ParsedFile::textOf($file), $found);

            $declared = [
                ...$declared,
                ...$found[1],
            ];
        }

        $phpunit = ParsedFile::reflectionOf(Assert::class);
        $names = array_values(array_filter(array_unique($declared), fn (string $name) => ! $phpunit->hasMethod($name)));

        return $names;
    }

    /**
     * The literal sentences handed to the call, also inside a construction or a static call among its arguments and
     * through a local that holds one, but not the failure message an assertion shows when it fails.
     *
     * @param  Expr\MethodCall|Expr\StaticCall  $call
     * @param  array<string, string>  $locals
     * @return list<string>
     */
    private static function sentencesOf(Expr\MethodCall|Expr\StaticCall $call, array $locals): array
    {
        if ($call->isPartialFunctionApplication()) {
            return [];
        }

        $sentences = [];
        $messageAt = self::messagePositionOf($call);

        foreach ($call->getArgs() as $position => $argument) {
            if ($position === $messageAt || $argument->name?->toString() === 'message') {
                continue;
            }

            foreach (self::literalTextsOf($argument->value, $locals) as $text) {
                if (self::regexMatch(self::PROSE, $text) === 1) {
                    $sentences[] = $text;
                }
            }
        }

        return $sentences;
    }

    /**
     * The literal texts an expected value writes: the value's own, a local's, each item's of a list and each
     * argument's of a construction or a static call, at any depth.
     *
     * @param  Expr  $value
     * @param  array<string, string>  $locals
     * @return list<string>
     */
    private static function literalTextsOf(Expr $value, array $locals): array
    {
        if ($value instanceof Expr\Variable && is_string($value->name) && isset($locals[$value->name])) {
            return [
                $locals[$value->name],
            ];
        }

        if ($value instanceof Expr\New_ || ($value instanceof Expr\StaticCall && ! $value->isPartialFunctionApplication())) {
            $arguments = array_filter($value->args, fn (Node $argument) => $argument instanceof Node\Arg);

            return array_merge([], ...array_map(fn (Node\Arg $argument) => self::literalTextsOf($argument->value, $locals), $arguments));
        }

        if (! $value instanceof Expr\Array_) {
            $text = self::literalTextOf($value);

            if ($text === null) {
                return [];
            }

            return [
                $text,
            ];
        }

        $items = array_filter($value->items, fn (Node\ArrayItem|null $item = null) => $item !== null);

        return array_merge([], ...array_map(fn (Node\ArrayItem $item) => self::literalTextsOf($item->value, $locals), $items));
    }

    /**
     * Where PHPUnit's or the architecture tests' assertion of that name takes its failure message; none for a call
     * neither declares.
     */
    private static function messagePositionOf(Expr\MethodCall|Expr\StaticCall $call): int|null
    {
        $name = $call->name instanceof Node\Identifier ? $call->name->toString() : '';
        $assert = ParsedFile::reflectionOf(Assert::class);

        // The architecture tests' own assertion takes its failure message as PHPUnit's do.
        if (! $assert->hasMethod($name)) {
            $assert = ParsedFile::reflectionOf(TestCase::class);
        }

        if (! $assert->hasMethod($name)) {
            return null;
        }

        foreach ($assert->method($name)->parameters() as $position => $parameter) {
            if ($parameter->name() === 'message') {
                return $position;
            }
        }

        return null;
    }

    /**
     * The words a string literal writes, joined or with values put into it, each value read as one word; none for
     * an expression that holds no literal.
     */
    private static function literalTextOf(Expr $value): string|null
    {
        if ($value instanceof String_) {
            return $value->value;
        }

        if ($value instanceof Expr\BinaryOp\Concat) {
            $left = self::literalTextOf($value->left);
            $right = self::literalTextOf($value->right);

            if ($left === null && $right === null) {
                return null;
            }

            return ($left ?? self::VALUE).($right ?? self::VALUE);
        }

        if (! $value instanceof InterpolatedString) {
            return null;
        }

        return implode('', array_map(
            fn (Node $piece) => $piece instanceof InterpolatedStringPart ? $piece->value : self::VALUE,
            $value->parts,
        ));
    }

    // ----------[ Tests ]----------

    /**
     * A test never compares a literal sentence, so rewording a text never breaks a
     * test. It asserts the exception class and its fields, or compares against what the code builds.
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
                    new FixtureCase('a sentence in a construction, a local or a page is found; the test\'s own texts, commands and keywords pass', ['tests/Fixtures/LiteralSentences/HiddenSentences.php'], [
                        [
                            'line' => 18,
                            'sentence' => 'The task was closed.',
                        ],
                        [
                            'line' => 25,
                            'sentence' => 'The plan was started.',
                        ],
                        [
                            'line' => 30,
                            'sentence' => 'Open tasks',
                        ],
                    ]),
                    new FixtureCase('no test asserts a literal sentence', ['tests/Fixtures/LiteralSentences/SentenceAssertion.php'], [
                        [
                            'line' => 17,
                            'sentence' => 'The task was closed.',
                        ],
                        [
                            'line' => 25,
                            'sentence' => 'The task was closed.',
                        ],
                        [
                            'line' => 25,
                            'sentence' => 'The plan was started.',
                        ],
                    ]),
                    new FixtureCase('a sentence is found alone and inside nested lists but single words pass', ['tests/Fixtures/LiteralSentences/SentenceAssertion.php'], [
                        [
                            'line' => 17,
                            'sentence' => 'The task was closed.',
                        ],
                        [
                            'line' => 25,
                            'sentence' => 'The task was closed.',
                        ],
                        [
                            'line' => 25,
                            'sentence' => 'The plan was started.',
                        ],
                    ]),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = 'Assert the exception class and its fields, or what the code builds.';

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/LiteralSentences';

            /**
             * The rules themselves, whose own tests compare the findings their rule writes.
             */
            private const string RULES = 'tests/Architecture';

            /**
             * Every rule's and tool's fixtures, which keep their faults on purpose.
             */
            private const string FIXTURES = 'tests/Fixtures';

            public function test_no_test_asserts_a_literal_sentence(): void
            {
                $found = [];

                foreach (CodeValidatorRegistry::findingsInFolders(LiteralSentenceAssertionScan::class, self::foldersWithTests()) as $path => $all) {
                    if (self::isLeftOut($path)) {
                        continue;
                    }

                    foreach ($all as $assertion) {
                        $found[] = str_replace(base_path().'/', '', $path).":{$assertion['line']} '{$assertion['sentence']}'";
                    }
                }

                $this->assertNoResults($found, self::HOW_TO_FIX);
            }

            public function test_a_sentence_is_found_alone_and_inside_nested_lists_but_single_words_pass(): void
            {
                $file = base_path(self::FIXTURE.'/SentenceAssertion.php');
                $found = array_column(CodeValidatorRegistry::findings(LiteralSentenceAssertionScan::class, [$file]), 'line');

                $this->assertSame([17, 25, 25], $found);
            }

            /**
             * Whether the file is a fixture or a rule, which the project test leaves out.
             */
            private static function isLeftOut(string $path): bool
            {
                return str_starts_with($path, base_path(self::FIXTURES)) || str_starts_with($path, base_path(self::RULES));
            }

            /**
             * The project's tests and every domain's.
             *
             * @return list<string>
             */
            private static function foldersWithTests(): array
            {
                $domainTests = array_map(fn (string $code) => dirname($code).'/tests', DomainFileReader::domainCode());

                return array_values(array_filter([base_path('tests'), ...$domainTests], is_dir(...)));
            }
        };
    }
}
