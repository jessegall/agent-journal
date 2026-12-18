<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\UnionType;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ResourceProperty;
use Tests\Architecture\Support\ResourceShapeReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\ResourceShapeWriter;

/**
 * A model's Resource that does not hold what its model holds: a column the model does not hide, or a relation, that
 * the Resource leaves out or types otherwise, and a property that is no column or relation of the model. Each fault is
 * "Resource<TAB>what is wrong".
 *
 * @extends CodeValidator<array{models: array<string, list<string>>, resources: array<string, list<string>>}>
 */
final readonly class ResourceShapeValidator extends CodeValidator
{
    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'resource-shape:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $models = [];
        $resources = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString();

            if ($name === null) {
                continue;
            }

            if (ResourceShapeReader::isModel($class)) {
                $properties = ResourceShapeReader::propertiesOf($class, $file->statements);

                $models[$name] = array_map(self::propertyText(...), $properties);
            } elseif (str_ends_with($name, 'Resource') && $class->getMethod('__construct') !== null) {
                $resources[$name] = array_values(array_map(self::parameterText(...), $class->getMethod('__construct')->params));
            }
        }

        return [
            [
                'models' => $models,
                'resources' => $resources,
            ],
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $models = [];
        $resources = [];
        $faults = [];

        foreach ($facts as $fileFacts) {
            foreach ($fileFacts as $fact) {
                $models += $fact['models'];
                $resources += $fact['resources'];
            }
        }

        foreach ($models as $model => $expected) {
            $resource = ResourceShapeReader::resourceOf($model);

            if (! isset($resources[$resource])) {
                continue;
            }

            $short = substr($resource, (int) strrpos($resource, '\\') + 1);

            foreach (array_diff($expected, $resources[$resource]) as $missing) {
                $faults[] = "{$short}\tholds no {$missing}";
            }

            $expectedNames = array_map(self::nameIn(...), $expected);

            foreach ($resources[$resource] as $actual) {
                if (! in_array(self::nameIn($actual), $expectedNames, true)) {
                    $faults[] = "{$short}\t{$actual} is no column or relation of its model";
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
        return 'A Resource holds every column its model does not hide and every relation, a to-many one as a collection of '
            .'the related Resources and a single one as an Option of the related Resource. Write them with '
            .'php tools/refactor resource-shapes --apply; a property that is no column or relation goes by hand.';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ResourceShapeWriter();
    }

    /**
     * A property as its type and name.
     */
    private static function propertyText(ResourceProperty $property): string
    {
        return "{$property->type} \${$property->name}";
    }

    /**
     * A constructor parameter as its type and name.
     */
    private static function parameterText(Param $parameter): string
    {
        $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : 'parameter';

        return self::typeText($parameter->type)." \${$name}";
    }

    /**
     * A type as the short names it is written with.
     */
    private static function typeText(Node|null $type): string
    {
        return match (true) {
            $type instanceof Identifier => $type->toString(),
            $type instanceof Name => $type->getLast(),
            $type instanceof NullableType => '?'.self::typeText($type->type),
            $type instanceof UnionType => implode('|', array_map(self::typeText(...), $type->types)),
            default => 'mixed',
        };
    }

    /**
     * The name in a "type $name" text.
     */
    private static function nameIn(string $text): string
    {
        return substr($text, (int) strrpos($text, '$') + 1);
    }

    // ----------[ Tests ]----------

    /**
     * Every Resource holds what its model holds.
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
                        'a Resource that leaves out a column or a relation, or holds what its model has not, is found; a hidden column is not asked for',
                        [
                            'tests/Fixtures/ResourceShapes',
                        ],
                        [
                            "BulbResource\tholds no int \$watts",
                            "BulbResource\tholds no Option \$lamp",
                            "LampResource\tholds no Option \$label",
                            "LampResource\tholds no Carbon \$createdAt",
                            "LampResource\tholds no Collection \$bulbs",
                            "LampResource\tstring \$shownName is no column or relation of its model",
                        ],
                    ),
                ];
            }
        };
    }
}
