<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use App\Casts\OptionCast;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\StoredValueScan;
use Tests\Architecture\Validators\Data\StoredOptionCastValidator;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Adds the documented value class to each saved Option's cast.
 */
final class StoredOptionCastWriter extends RefactorTool
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->writeCasts(...)];
    }

    /**
     * Writes the casts the storage rule finds across the supplied tree.
     */
    private function writeCasts(CodebaseTree $tree): void
    {
        $facts = [];
        $declarations = [];

        $files = $tree->files(['extends', 'trait', 'enum'], within: self::isSource(...));

        foreach ($files as $file) {
            if ($file->isTest()) {
                continue;
            }

            $fileFacts = StoredValueScan::factsOf($file->statements);
            array_push($facts, ...$fileFacts);

            if (! array_any($fileFacts, self::hasUncastOption(...))) {
                continue;
            }

            foreach ($file->nodesOf(ClassLike::class) as $class) {
                if ($class->namespacedName !== null) {
                    $declarations[$class->namespacedName->toString()] = [$file, $class];
                }
            }
        }

        foreach (StoredOptionCastValidator::missingCasts($facts) as $cast) {
            [$file, $class] = $declarations[$cast['class']];

            foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
                if ($parameter->var instanceof Variable && $parameter->var->name === $cast['property']) {
                    self::writeCast($file, $parameter, $cast['value']);
                }
            }
        }
    }

    /**
     * Whether the file can declare production types or supply a fixture.
     */
    private static function isSource(string $path): bool
    {
        return ! str_contains($path, '/tests/') || str_contains($path, '/tests/Fixtures/');
    }

    /**
     * Whether a declared type has an Option whose cast might need an edit.
     *
     * @param  array{options: list<array{hasCast: bool}>}  $type
     */
    private static function hasUncastOption(array $type): bool
    {
        return array_any($type['options'], static fn (array $option): bool => ! $option['hasCast']);
    }

    /**
     * Adds the value to an existing OptionCast or gives the property an attribute of its own.
     */
    private static function writeCast(TreeFile $file, Param $parameter, string $value): void
    {
        $valueClass = self::nameIn($file, $value);
        $valueArgument = new Arg(new ClassConstFetch($valueClass, 'class'));

        foreach ($parameter->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $name = CodebaseTree::resolvedNameOf($attribute->name);

                if (($name === WithCast::class || $name === WithCastAndTransformer::class)
                    && StoredValueScan::classConstantOf($attribute->args[0]->value ?? null) === OptionCast::class) {
                    $attribute->args[1] = $valueArgument;
                    $file->markChanged();

                    return;
                }
            }
        }

        $attributeName = self::nameIn($file, WithCast::class);
        $castClass = self::nameIn($file, OptionCast::class);
        $arguments = [new Arg(new ClassConstFetch($castClass, 'class')), $valueArgument];
        $attribute = new Attribute($attributeName, $arguments);
        $parameter->attrGroups = [new AttributeGroup([$attribute]), ...$parameter->attrGroups];

        $file->markChanged();
    }

    /**
     * The class's short name in the file, or its full name when an import already uses the short one.
     */
    private static function nameIn(TreeFile $file, string $class): Name
    {
        $short = ClassNameText::shortName($class);
        $imported = $file->imports()[strtolower($short)] ?? $class;
        $resolved = new FullyQualified($class);

        if ($imported !== $class) {
            return $resolved;
        }

        if (! $file->sharesNamespaceWith($class)) {
            $file->import($class);
        }

        return new Name($short, ['resolvedName' => $resolved]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $folder = 'tests/Fixtures/StoredOptionCasts';

                return [
                    new ToolFixtureCase(
                        'writes missing casts and corrects the value of an existing cast',
                        new StoredOptionCastWriter(),
                        ["{$folder}/Sources.php", "{$folder}/Values.php"],
                    ),
                ];
            }
        };
    }
}
