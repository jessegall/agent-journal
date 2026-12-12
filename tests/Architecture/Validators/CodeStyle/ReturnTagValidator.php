<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\ReturnTagWriter;

/**
 * A method whose doc comment carries tags, such as @param or @template, but no @return, while it returns a value.
 * Each fault is "line<TAB>Class::method".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ReturnTagValidator extends ArchitectureValidator
{
    /**
     * The return types that give back no value.
     */
    private const array NO_VALUE_TYPES = [
        'void',
        'never',
    ];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'return-tag:1';
    }

    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $type) {
            $typeName = $type->name === null ? 'class@anonymous' : $type->name->toString();

            foreach ($type->getMethods() as $method) {
                if (self::lacksReturnTag($method)) {
                    $faults[] = "{$method->getStartLine()}\t{$typeName}::{$method->name->toString()}";
                }
            }
        }

        return $faults;
    }

    public function message(): string
    {
        return 'A doc comment with tags also says what the method returns: add its @return line. Add them all with '
            .'php tools/refactor return-tags --apply';
    }

    public function fixingTool(): RefactorTool
    {
        return new ReturnTagWriter();
    }

    /**
     * Whether the method returns a value and its doc comment carries tags but no @return.
     */
    public static function lacksReturnTag(ClassMethod $method): bool
    {
        $comment = $method->getDocComment()?->getText() ?? '';
        $returnType = $method->returnType;
        $givesValue = $returnType !== null && ! self::isNoValue($returnType);
        $hasTags = self::regexMatch('/^\s*\*\s*@\w/m', $comment) === 1;
        $hasReturn = str_contains($comment, '@return') || str_contains($comment, '{@inheritDoc}');

        return $givesValue && $hasTags && ! $hasReturn;
    }

    /**
     * Whether the return type gives back no value.
     */
    private static function isNoValue(object $returnType): bool
    {
        return $returnType instanceof Identifier && in_array($returnType->toLowerString(), self::NO_VALUE_TYPES, true);
    }

    // ----------[ Tests ]----------

    /**
     * Every doc comment with tags says what its method returns.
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
                        'a tagged doc comment with no return line is found; a void, untagged or inherited one is not',
                        ['tests/Fixtures/ReturnTags'],
                        ["17\tShelf::isShelved", "27\tShelf::titlesOf"],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
