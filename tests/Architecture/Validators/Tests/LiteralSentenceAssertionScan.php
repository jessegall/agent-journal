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

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'literal-sentence-assertions-7';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $calls = [
            ...NodeIndex::findInstanceOf($file->statements, Expr\MethodCall::class),
            ...NodeIndex::findInstanceOf($file->statements, Expr\StaticCall::class),
        ];

        usort($calls, fn (Node $first, Node $second) => $first->getStartFilePos() <=> $second->getStartFilePos());

        $results = [];

        foreach (array_filter($calls, self::isAssertion(...)) as $call) {
            foreach (self::sentencesOf($call) as $sentence) {
                $results[] = [
                    'line' => $call->getStartLine(),
                    'sentence' => $sentence,
                ];
            }
        }

        return $results;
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
     * The literal sentences handed to the call itself, not those inside a call or construction among its arguments,
     * nor the failure message an assertion shows when it fails.
     *
     * @param  Expr\MethodCall|Expr\StaticCall  $call
     * @return list<string>
     */
    private static function sentencesOf(Expr\MethodCall|Expr\StaticCall $call): array
    {
        if ($call->isFirstClassCallable()) {
            return [];
        }

        $sentences = [];
        $messageAt = self::messagePositionOf($call);

        foreach ($call->getArgs() as $position => $argument) {
            if ($position === $messageAt || $argument->name?->toString() === 'message') {
                continue;
            }

            foreach (self::literalTextsOf($argument->value) as $text) {
                if (self::regexMatch('/\S\s+\S/', $text) === 1) {
                    $sentences[] = $text;
                }
            }
        }

        return $sentences;
    }

    /**
     * The literal texts an expected value writes: the value's own, or each item's of a list, at any depth, so a
     * sentence wrapped in an array is read as well.
     *
     * @param  Expr  $value
     * @return list<string>
     */
    private static function literalTextsOf(Expr $value): array
    {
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

        return array_merge([], ...array_map(fn (Node\ArrayItem $item) => self::literalTextsOf($item->value), $items));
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

            return ($left ?? 'value').($right ?? 'value');
        }

        if (! $value instanceof InterpolatedString) {
            return null;
        }

        return implode('', array_map(
            fn (Node $piece) => $piece instanceof InterpolatedStringPart ? $piece->value : 'value',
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
                    new FixtureCase('no test asserts a literal sentence', ['tests/Fixtures/LiteralSentences'], [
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
                    new FixtureCase('a sentence is found alone and inside nested lists but single words pass', ['tests/Fixtures/LiteralSentences'], [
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

            private const string HOW_TO_FIX = 'Assert the exception class and its fields, or what the code builds.';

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
