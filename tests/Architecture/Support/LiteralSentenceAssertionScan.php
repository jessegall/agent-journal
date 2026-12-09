<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use PHPUnit\Framework\Assert;
use Tests\Architecture\TestCase as ArchitectureTestCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each assertion of a test that takes a literal sentence, a string literal with white space between two words, as
 * one of its own arguments, values put into it included: its line and the sentence. The assert verbs of the test
 * journal and its fixture objects are left out: they take the names and values the test itself arranged.
 *
 * @implements FileScan<array{line: int, sentence: string}>
 */
final readonly class LiteralSentenceAssertionScan implements FileScan
{
    public function key(): string
    {
        return 'literal-sentence-assertions-7';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $calls = [
            ...$finder->findInstanceOf($file->statements, Expr\MethodCall::class),
            ...$finder->findInstanceOf($file->statements, Expr\StaticCall::class),
        ];
        usort($calls, fn (Node $first, Node $second) => $first->getStartFilePos() <=> $second->getStartFilePos());
        $results = [];

        foreach (array_filter($calls, self::isAssertion(...)) as $call) {
            foreach (self::sentencesOf($call) as $sentence) {
                $results[] = ['line' => $call->getStartLine(), 'sentence' => $sentence];
            }
        }

        return $results;
    }

    private static function isAssertion(Expr\MethodCall|Expr\StaticCall $node): bool
    {
        return $node->name instanceof Node\Identifier
            && preg_match('/^(assert|expectExceptionMessage)/', $node->name->toString()) === 1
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
            ...(DomainFileReader::pathsMatching(base_path('tests/Support/Seeding/*.php'))),
            ...(DomainFileReader::pathsMatching(base_path('domain/*/tests/Fixtures/*FixtureCatalogue.php'))),
        ];
        $declared = [];

        foreach ($files as $file) {
            preg_match_all('/public function (assert\w+)\(/', (string) file_get_contents($file), $found);
            $declared = [...$declared, ...$found[1]];
        }

        $phpunit = Reflector::of(Assert::class);
        $names = array_values(array_filter(array_unique($declared), fn (string $name) => ! $phpunit->hasMethod($name)));

        return $names;
    }

    /**
     * The literal sentences handed to the call itself, not those inside a call or construction among its arguments,
     * nor the failure message an assertion shows when it fails.
     *
     * @return list<string>
     */
    private static function sentencesOf(Expr\MethodCall|Expr\StaticCall $call): array
    {
        $sentences = [];
        $messageAt = self::messagePositionOf($call);

        foreach ($call->getArgs() as $position => $argument) {
            if ($position === $messageAt || $argument->name?->toString() === 'message') {
                continue;
            }

            foreach (self::literalTextsOf($argument->value) as $text) {
                if (preg_match('/\S\s+\S/', $text) === 1) {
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
     * @return list<string>
     */
    private static function literalTextsOf(Expr $value): array
    {
        if (! $value instanceof Expr\Array_) {
            $text = self::literalTextOf($value);

            return $text === null ? [] : [$text];
        }

        $items = array_filter($value->items, fn (Node\ArrayItem|null $item) => $item !== null);

        return array_merge([], ...array_map(fn (Node\ArrayItem $item) => self::literalTextsOf($item->value), $items));
    }

    /**
     * Where PHPUnit's or the architecture tests' assertion of that name takes its failure message; none for a call
     * neither declares.
     */
    private static function messagePositionOf(Expr\MethodCall|Expr\StaticCall $call): int|null
    {
        $name = $call->name instanceof Node\Identifier ? $call->name->toString() : '';
        $assert = Reflector::of(Assert::class);

        // The architecture tests' own assertion takes its failure message as PHPUnit's do.
        if (! $assert->hasMethod($name)) {
            $assert = Reflector::of(ArchitectureTestCase::class);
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

            return $left === null && $right === null ? null : ($left ?? 'value').($right ?? 'value');
        }

        if (! $value instanceof InterpolatedString) {
            return null;
        }

        return implode('', array_map(
            fn (Node $piece) => $piece instanceof InterpolatedStringPart ? $piece->value : 'value',
            $value->parts,
        ));
    }
}
