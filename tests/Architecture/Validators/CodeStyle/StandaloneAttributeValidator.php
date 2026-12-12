<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use PhpParser\Node;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\StandaloneAttributeWriter;

/**
 * An attribute on a property or a promoted parameter stands on its own line above it.
 *
 * @phpstan-type SharedLine array{start: int, end: int, line: int, indent: string}
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class StandaloneAttributeValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'standalone-attribute:1';
    }

    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (self::sharedLinesIn($file->statements, $file->code) as $shared) {
            $faults[] = "{$shared['line']}\tan attribute shares its line";
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Put the attribute on its own line. Fix them all with php tools/refactor standalone-attributes --apply';
    }

    public function fixingTool(): RefactorTool
    {
        return new StandaloneAttributeWriter();
    }

    /**
     * The gap after each attribute group of a property or promoted parameter that the declaration continues on the same
     * line, with the indentation of the attribute's own line.
     *
     * @param  array<Node>  $statements
     * @return list<SharedLine>
     */
    public static function sharedLinesIn(array $statements, string $code): array
    {
        $shared = [];
        $declarations = NodeIndex::find($statements, static fn (Node $node): bool => $node instanceof Property || ($node instanceof Param && $node->flags !== 0));

        foreach ($declarations as $declaration) {
            foreach (AttributeOrderValidator::groupsOf($declaration) as $group) {
                $start = $group->getEndFilePos() + 1;
                $length = strspn($code, " \t", $start);
                $isFollowed = $length > 0 && ! in_array($code[$start + $length] ?? "\n", ["\n", "\r"], true);

                if ($isFollowed) {
                    $shared[] = ['start' => $start, 'end' => $start + $length, 'line' => $group->getStartLine(), 'indent' => self::indentAt($code, $group->getStartFilePos())];
                }
            }
        }

        return $shared;
    }

    /**
     * The white space that opens the line holding the position.
     */
    private static function indentAt(string $code, int $position): string
    {
        $lineStart = strrpos(substr($code, 0, $position), "\n");
        $from = $lineStart === false ? 0 : $lineStart + 1;

        return substr($code, $from, strspn($code, " \t", $from));
    }

    // ----------[ Tests ]----------

    /**
     * An attribute that shares its line with a property or promoted parameter is found; one on its own line passes.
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
                return [
                    new FixtureCase(
                        'an attribute sharing its line with a property or promoted parameter is found',
                        ['tests/Fixtures/StandaloneAttributes/Card.php'],
                        [
                            "12\tan attribute shares its line",
                            "18\tan attribute shares its line",
                        ],
                    ),
                ];
            }
        };
    }
}
