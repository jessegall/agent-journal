<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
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
 * A model's Resource that does not hold what its model holds: a column the model does not hide, or a relation marked
 * #[RelatedResourceOf], that it leaves out or types otherwise; a property that is no column, relation or question of the
 * model; an id below another value; an Option or relation with a default; and a Resource not marked #[Generated]. Each
 * fault is "Resource<TAB>what is wrong".
 *
 * @extends CodeValidator<array{models: array<string, array{properties: list<string>, ids: list<string>, questions: list<string>}>, resources: array<string, array{parameters: list<array{text: string, name: string, hasDefault: bool}>, isGenerated: bool}>}>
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
        return 'resource-shape:2';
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
            $constructor = $class->getMethod('__construct');

            if ($name === null) {
                continue;
            }

            if (ResourceShapeReader::isModel($class)) {
                $models[$name] = self::modelFactsOf($class, $file->statements);
            } elseif (str_ends_with($name, 'Resource') && $constructor !== null) {
                $resources[$name] = [
                    'parameters' => array_values(array_map(self::parameterFactsOf(...), $constructor->params)),
                    'isGenerated' => self::isGenerated($class),
                ];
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

            if (isset($resources[$resource])) {
                array_push($faults, ...self::faultsOf($resource, $expected, $resources[$resource]));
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
        return 'A Resource is generated from its model: marked #[Generated], the id and every other id first, then every '
            .'column the model does not hide, then every relation marked #[RelatedResourceOf], a to-many one a collection '
            .'of the related Resources and a single one an Option of the related Resource. An Option takes no default. A '
            .'property that is no column or relation is a question of the model. Write them with '
            .'php tools/refactor resource-shapes --apply.';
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
     * The faults of one Resource against what its model gives it.
     *
     * @param  string  $resource
     * @param  array{properties: list<string>, ids: list<string>, questions: list<string>}  $expected
     * @param  array{parameters: list<array{text: string, name: string, hasDefault: bool}>, isGenerated: bool}  $actual
     * @return list<string>
     */
    private static function faultsOf(string $resource, array $expected, array $actual): array
    {
        $short = substr($resource, (int) strrpos($resource, '\\') + 1);
        $texts = array_column($actual['parameters'], 'text');
        $names = array_column($actual['parameters'], 'name');
        $expectedNames = array_map(self::nameIn(...), $expected['properties']);
        $faults = [];

        if (! $actual['isGenerated']) {
            $faults[] = "{$short}\tcarries no #[Generated('resource-shapes')]";
        }

        foreach (array_diff($expected['properties'], $texts) as $missing) {
            $faults[] = "{$short}\tholds no {$missing}";
        }

        foreach ($actual['parameters'] as $parameter) {
            $isExpected = in_array($parameter['name'], $expectedNames, true);

            if (! $isExpected && ! in_array($parameter['name'], $expected['questions'], true)) {
                $faults[] = "{$short}\t{$parameter['text']} is no column, relation or question of its model";
            } elseif ($isExpected && $parameter['hasDefault']) {
                $faults[] = "{$short}\t\${$parameter['name']} takes no default";
            }
        }

        $topNames = array_slice($names, 0, count($expected['ids']));

        if (array_diff($expected['ids'], $topNames) !== []) {
            $faults[] = "{$short}\tan id stands below another value";
        }

        return $faults;
    }

    /**
     * What the model gives its Resource: the text of each property, the names of its ids and of its questions.
     *
     * @param  Class_  $model
     * @param  list<Node>  $statements
     * @return array{properties: list<string>, ids: list<string>, questions: list<string>}
     */
    private static function modelFactsOf(Class_ $model, array $statements): array
    {
        $properties = ResourceShapeReader::propertiesOf($model, $statements);
        $ids = array_filter($properties, ResourceShapeReader::isId(...));
        $questions = array_filter($model->getMethods(), self::isQuestion(...));

        return [
            'properties' => array_map(self::propertyText(...), $properties),
            'ids' => array_values(array_map(self::propertyName(...), $ids)),
            'questions' => array_values(array_map(self::methodName(...), $questions)),
        ];
    }

    /**
     * Whether a method of the model is one a Resource may carry as a property: public, of the record, without
     * arguments.
     */
    private static function isQuestion(ClassMethod $method): bool
    {
        $required = array_filter($method->params, self::isRequired(...));

        return $method->isPublic() && ! $method->isStatic() && $required === [];
    }

    /**
     * Whether a parameter must be given.
     */
    private static function isRequired(Param $parameter): bool
    {
        return $parameter->default === null && ! $parameter->variadic;
    }

    /**
     * The name of a method.
     */
    private static function methodName(ClassMethod $method): string
    {
        return $method->name->toString();
    }

    /**
     * The name of a property.
     */
    private static function propertyName(ResourceProperty $property): string
    {
        return $property->name;
    }

    /**
     * The text of a property as the rule compares it.
     */
    private static function propertyText(ResourceProperty $property): string
    {
        $related = $property->relatedModel === null ? '' : "#[RelatedResourceOf({$property->relatedModelName()})] ";

        return "{$related}{$property->type} \${$property->name}";
    }

    /**
     * The facts of one parameter of a Resource's constructor.
     *
     * @param  Param  $parameter
     * @return array{text: string, name: string, hasDefault: bool}
     */
    private static function parameterFactsOf(Param $parameter): array
    {
        $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : 'parameter';
        $related = self::relatedModelOf($parameter);
        $prefix = $related === null ? '' : "#[RelatedResourceOf({$related})] ";

        return [
            'text' => $prefix.self::typeWithoutSelection($parameter->type)." \${$name}",
            'name' => $name,
            'hasDefault' => $parameter->default !== null,
        ];
    }

    /**
     * The type of a parameter, an Option that may not have been selected read as the Option it holds.
     *
     * @param  Node|null  $type
     * @return string
     */
    private static function typeWithoutSelection(Node|null $type = null): string
    {
        $text = self::typeText($type);

        if ($text === 'Option|Optional') {
            return 'Option';
        }

        return $text;
    }

    /**
     * The short name of the model a parameter's #[RelatedResourceOf] names; none for a parameter without it.
     */
    private static function relatedModelOf(Param $parameter): string|null
    {
        foreach ($parameter->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $value = $attribute->args[0]->value ?? null;
                $isRelated = $attribute->name->getLast() === 'RelatedResourceOf';

                if ($isRelated && $value instanceof ClassConstFetch && $value->class instanceof Name) {
                    return $value->class->getLast();
                }
            }
        }

        return null;
    }

    /**
     * Whether the class carries #[Generated] with the resource generator's key.
     */
    private static function isGenerated(Class_ $class): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $value = $attribute->args[0]->value ?? null;
                $isGenerated = $attribute->name->getLast() === 'Generated';

                if ($isGenerated && $value instanceof String_ && $value->value === ResourceShapeWriter::key()) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  Node|null  $type
     * @return string
     */
    private static function typeText(Node|null $type = null): string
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
     * @param  string  $text
     * @return string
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
                        'a Resource that leaves out a column or a relation, holds what is no column, relation or question of its model, puts an id below another value, gives an Option a default or is not marked generated is found; a hidden column is not asked for',
                        ['tests/Fixtures/ResourceShapes'],
                        [
                            "BulbResource\tholds no #[RelatedResourceOf(Lamp)] Option \$lamp",
                            "BulbResource\tan id stands below another value",
                            "LampResource\tcarries no #[Generated('resource-shapes')]",
                            "LampResource\tholds no Carbon \$createdAt",
                            "LampResource\tholds no Option \$glowCount",
                            "LampResource\tholds no #[RelatedResourceOf(Bulb)] Collection \$bulbs",
                            "LampResource\tstring \$shownName is no column, relation or question of its model",
                            "LampResource\t\$label takes no default",
                        ],
                    ),
                ];
            }
        };
    }
}
