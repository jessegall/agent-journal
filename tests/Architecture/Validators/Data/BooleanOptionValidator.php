<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\DocumentationComment;

/**
 * An Option around a yes or no: it has three answers where its reader needs two. Each fault is "line<TAB>type".
 *
 * @extends CodeValidator<string>
 */
final readonly class BooleanOptionValidator extends CodeValidator
{
    /**
     * The classes of a value that may be missing.
     */
    private const array OPTION_CLASSES = ['Option', 'ClearableOption'];

    /**
     * The doc types of a yes or no.
     */
    private const array BOOLEAN_TYPES = ['bool', 'boolean', 'true', 'false'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (self::commentsIn($file->statements) as $comment) {
            foreach (DocumentationComment::genericTypesOf($comment->getText()) as $type) {
                if (self::isBooleanOption($type)) {
                    $faults[] = "{$comment->getStartLine()}\t{$type}";
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A yes or no is never an Option. Give the plain bool: a fact that has to be asked for is a method that '
            .'throws RelationNotSelected when it was not, and a third answer is an enum named for what it says.';
    }

    /**
     * The doc comments of the classes, their methods and their properties.
     *
     * @param  array<Node>  $statements
     * @return list<Doc>
     */
    private static function commentsIn(array $statements): array
    {
        $nodes = [
            ...NodeIndex::findInstanceOf($statements, ClassLike::class),
            ...NodeIndex::findInstanceOf($statements, ClassMethod::class),
            ...NodeIndex::findInstanceOf($statements, Property::class),
        ];

        $comments = array_map(static fn (Node $node): Doc|null => $node->getDocComment(), $nodes);

        return array_values(array_filter($comments));
    }

    /**
     * Whether the type is an Option that may hold a yes or no.
     */
    private static function isBooleanOption(GenericTypeNode $type): bool
    {
        $class = class_basename((string) $type->type);

        return in_array($class, self::OPTION_CLASSES, true) && array_any($type->genericTypes, self::isBoolean(...));
    }

    /**
     * Whether the type is a yes or no, or may be one.
     */
    private static function isBoolean(TypeNode $type): bool
    {
        if ($type instanceof UnionTypeNode) {
            return array_any($type->types, self::isBoolean(...));
        }

        return $type instanceof IdentifierTypeNode && in_array($type->name, self::BOOLEAN_TYPES, true);
    }

    // ----------[ Tests ]----------

    /**
     * An Option of a yes or no is found; an Option of something else and a plain bool are not.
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
                    new FixtureCase(
                        'an Option that may hold a yes or no is found, also inside a list; one of a count and a plain bool are not',
                        ['tests/Fixtures/BooleanOptions'],
                        ["16\tOption<bool>", "30\tOption<(bool | string)>", "11\tOption<bool>"],
                    ),
                ];
            }
        };
    }
}
