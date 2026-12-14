<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Trait_;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The types a file declares, each with what kind of type it is, what it extends and implements, and the traits it
 * uses.
 *
 * @extends CodeValidator<array{type: string, kind: string, extends: list<string>, implements: list<string>, traits: list<string>}>
 */
final readonly class TypeShapeScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'type-shapes-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $shapes = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $type) {
            if ($type->namespacedName === null) {
                continue;
            }

            $shapes[] = [
                'type' => $type->namespacedName->toString(),
                'kind' => self::typeOf($type),
                'extends' => self::namesOf(match (true) {
                    $type instanceof Class_ => $type->extends === null ? [] : [$type->extends],
                    $type instanceof Interface_ => $type->extends,
                    default => [],
                }),
                'implements' => self::namesOf($type instanceof Class_ || $type instanceof Enum_ ? $type->implements : []),
                'traits' => self::namesOf(array_merge(...array_map(
                    fn (TraitUse $use) => $use->traits,
                    NodeIndex::findInstanceOf($type->stmts, TraitUse::class),
                ))),
            ];
        }

        return $shapes;
    }

    /**
     * @param  ClassLike  $type
     * @return string
     */
    private static function typeOf(ClassLike $type): string
    {
        return match (true) {
            $type instanceof Interface_ => 'interface',
            $type instanceof Trait_ => 'trait',
            $type instanceof Enum_ => 'enum',
            default => 'class',
        };
    }

    /**
     * @param  array<Name>  $names
     * @return list<string>
     */
    private static function namesOf(array $names): array
    {
        return array_values(array_map(fn (Name $name) => $name->toString(), $names));
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
