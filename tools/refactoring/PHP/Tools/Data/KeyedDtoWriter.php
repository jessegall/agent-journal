<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\KeyedBuildReader;
use Tests\Architecture\Validators\Data\HandBuiltValueValidator;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\OptionNodeBuilder;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeValueTypeReader;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Fixes what KeyedDtoValidator finds: XDto::from(['a' => $a]) becomes new XDto(...), its values in the order of the
 * constructor, a plain value of an Option made an Option. A build that ::from() would cast in another way, or that
 * misses a value, is listed for a user. Run it with php tools/refactor keyed-dtos [--apply].
 */
final class KeyedDtoWriter extends RefactorTool
{
    /**
     * The most values that stand in their order without their names.
     */
    private const int UNNAMED_LIMIT = 4;

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->buildWithNew(...),
        ];
    }

    /**
     * Writes a new in place of each build of a Dto from an array keyed by hand.
     */
    #[AllowsEveryFile('it reads the family of every class to find the Dtos')]
    private function buildWithNew(CodebaseTree $tree): void
    {
        $dtos = self::dtosOf($tree);
        $types = new TreeValueTypeReader($tree, new TypeFamilyIndex($tree));

        foreach ($tree->files('::from(') as $file) {
            foreach (KeyedBuildReader::buildsIn($file->statements) as $build) {
                $class = $dtos[KeyedBuildReader::classOf($build)] ?? null;

                if ($class === null) {
                    continue;
                }

                $arguments = self::argumentsOf($class, KeyedBuildReader::valuesOf($build), $types);

                if ($arguments === null) {
                    fwrite(
                        STDERR,
                        "{$file->path}:{$build->getStartLine()}: build this Dto by hand, as a value of it is missing or cast\n",
                    );

                    continue;
                }

                self::write($file, $build, $arguments);
            }
        }
    }

    /**
     * The Dtos ::from() builds as their constructor does, by their names.
     *
     * @param  CodebaseTree  $tree
     * @return array<string, Class_>
     */
    private static function dtosOf(CodebaseTree $tree): array
    {
        $classes = [];
        $parents = [];
        $buildable = [];

        foreach ($tree->files('class ') as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                foreach (Option::fromValue($class->namespacedName) as $name) {
                    $classes[$name->toString()] = $class;
                }
            }

            foreach (HandBuiltValueValidator::classFactsIn($file->statements) as $fact) {
                $parents[$fact['name']] = $fact['parent'];

                $buildable[$fact['name']] = $fact['isBuildable'];
            }
        }

        return array_filter(
            $classes,
            static fn (string $name): bool => ($buildable[$name] ?? false) && HandBuiltValueValidator::isDto(
                $name,
                $parents,
            ),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * Puts the new in place of the build, with what its arguments name imported.
     *
     * @param  TreeFile  $file
     * @param  StaticCall  $build
     * @param  list<Arg>  $arguments
     */
    private static function write(TreeFile $file, StaticCall $build, array $arguments): void
    {
        /** @var Name $class */
        $class = $build->class;

        $file->replace($build, new New_(clone $class, $arguments));

        foreach ($arguments as $argument) {
            if ($argument->value instanceof New_ && $argument->value->getAttribute('origNode') === null) {
                $file->import(None::class);
            }

            if ($argument->value instanceof StaticCall && $argument->value->getAttribute('origNode') === null) {
                $file->import(Option::class);
            }
        }
    }

    /**
     * The arguments of the constructor, in its order, by name where they are many or leave one out; null when a value is
     * missing, unknown to the constructor or of another type than it takes.
     *
     * @param  Class_  $class
     * @param  array<string, Expr>  $values
     * @param  TreeValueTypeReader  $types
     * @return list<Arg>|null
     */
    private static function argumentsOf(Class_ $class, array $values, TreeValueTypeReader $types): array|null
    {
        $arguments = [];
        $leavesOut = false;

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            $name = RelationApiWriter::parameterName($parameter);

            $value = $values[$name] ?? null;

            unset($values[$name]);

            if ($value === null && $parameter->default !== null) {
                $leavesOut = true;

                continue;
            }

            $argument = self::argumentFor($parameter, $value, $types);

            if ($argument === null) {
                return null;
            }

            $arguments[] = new Arg($argument, name: $leavesOut || count(
                $class->getMethod('__construct')->params ?? [],
            ) > self::UNNAMED_LIMIT
                ? new Identifier($name)
                : null);
        }

        if ($values !== []) {
            return null;
        }

        return $arguments;
    }

    /**
     * The value as the parameter takes it; null when ::from() would have made it of something else, or when there is no
     * value and the parameter is no Option.
     */
    private static function argumentFor(Param $parameter, Expr|null $value, TreeValueTypeReader $types): Expr|null
    {
        $declared = $parameter->type instanceof Name ? CodebaseTree::resolvedNameOf($parameter->type) : null;

        if ($declared === Option::class) {
            return self::optionFor($value, $types);
        }

        if (self::castsItems($parameter)) {
            return null;
        }

        $isCastArray = $declared !== null && $value instanceof Array_;

        $isCastValue = $declared !== null && $value !== null && in_array($types->typeOf($value), [
            'string',
            'int',
            'array',
        ], true);

        if ($isCastArray || $isCastValue) {
            return null;
        }

        return $value;
    }

    /**
     * Whether ::from() builds each item of the list the parameter takes.
     */
    private static function castsItems(Param $parameter): bool
    {
        foreach ($parameter->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (CodebaseTree::resolvedNameOf($attribute->name) === DataCollectionOf::class) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The Option of the value: none for no value, the value itself when it is an Option; null when its type cannot be
     * told.
     */
    private static function optionFor(Expr|null $value, TreeValueTypeReader $types): Expr|null
    {
        $isNull = $value instanceof ConstFetch && $value->name->toLowerString() === 'null';

        if ($value === null || $isNull) {
            return OptionNodeBuilder::none();
        }

        $type = $types->typeOf($value);

        if ($type === null) {
            return null;
        }

        if (is_a($type, Option::class, true)) {
            return $value;
        }

        return OptionNodeBuilder::fromValue($value);
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixture: values in another order, a plain note, a note that is an Option already, none, and a build
     * that misses a value and one of a list of values, which both stay.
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
                return [
                    new ToolFixtureCase(
                        'a Dto built from an array keyed by hand is built with new, in the order of its constructor',
                        new KeyedDtoWriter(),
                        [
                            'tests/Fixtures/RefactorTools/KeyedDtos/LampBatch.php',
                            'tests/Fixtures/RefactorTools/KeyedDtos/LampOrder.php',
                            'tests/Fixtures/RefactorTools/KeyedDtos/Workshop.php',
                        ],
                    ),
                ];
            }
        };
    }
}
