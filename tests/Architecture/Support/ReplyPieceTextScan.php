<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\States\Decisions\ContextLine;
use App\States\Decisions\MessageLine;
use PhpParser\Node;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassConst;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The text each answer line is made with, when it is written as a string: a literal or a constant of the same class
 * is found by its key, for the test to check that it names a registered agent text; a string built from pieces is
 * found as raw words.
 *
 * @extends ArchitectureValidator<array{line: int, key: string|null}>
 */
final readonly class ReplyPieceTextScan extends ArchitectureValidator
{
    private const array REPLY_PIECES = [ContextLine::class, MessageLine::class];

    public function key(): string
    {
        return 'answer-part-texts-1';
    }

    public function collect(ParsedFile $file): array
    {
        $constants = self::stringConstantsIn(NodeIndex::findInstanceOf($file->statements, ClassConst::class));
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, New_::class) as $new) {
            $isReplyPiece = $new->class instanceof Name && in_array($new->class->toString(), self::REPLY_PIECES, true);
            $text = $new->args[0]->value ?? null;

            if (! $isReplyPiece || ! $text instanceof Node) {
                continue;
            }

            $found = [...$found, ...self::textOf($text, $constants)];
        }

        return $found;
    }

    /**
     * @param  array<string, string>  $constants
     * @return list<array{line: int, key: string|null}>
     */
    private static function textOf(Node $text, array $constants): array
    {
        $isSelfConstant = $text instanceof ClassConstFetch && $text->name instanceof Identifier
            && array_key_exists($text->name->toString(), $constants);

        return match (true) {
            $text instanceof String_ => [['line' => $text->getStartLine(), 'key' => $text->value]],
            $isSelfConstant => [['line' => $text->getStartLine(), 'key' => $constants[$text->name->toString()]]],
            $text instanceof Concat, $text instanceof InterpolatedString => [['line' => $text->getStartLine(), 'key' => null]],
            default => [],
        };
    }

    /**
     * @param  array<ClassConst>  $declarations
     * @return array<string, string>
     */
    private static function stringConstantsIn(array $declarations): array
    {
        $constants = [];

        foreach ($declarations as $declaration) {
            foreach ($declaration->consts as $constant) {
                if ($constant->value instanceof String_) {
                    $constants[$constant->name->toString()] = $constant->value->value;
                }
            }
        }

        return $constants;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('every reply line given a string names a registered text', ['tests/Fixtures/AnswerParts'], [['line' => 24, 'key' => 'core.root.guide'], ['line' => 25, 'key' => 'core.root.guide'], ['line' => 26, 'key' => 'core.nobody.wrote_this'], ['line' => 27, 'key' => null]]), new FixtureCase('an unknown key and words put together are found', ['tests/Fixtures/AnswerParts'], [['line' => 24, 'key' => 'core.root.guide'], ['line' => 25, 'key' => 'core.root.guide'], ['line' => 26, 'key' => 'core.nobody.wrote_this'], ['line' => 27, 'key' => null]])];
    }
}
