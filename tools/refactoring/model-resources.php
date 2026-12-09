<?php

declare(strict_types=1);

use App\Domains\DomainRegistry;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\JournalModel;
use App\Models\Support\RelatedResource;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt;
use PhpParser\Node\UnionType;
use PhpParser\NodeFinder;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Tests\Architecture\Support\ModelFileList;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\RefactoringTool;
use Tools\Refactoring\SourceEdit;

/**
 * Writes each relation of a model into its resource: a to-many relation a Collection of the related resources under
 * #[DataCollectionOf], a single one a RelatedResource under #[RelatedResourceOf]; either is empty when not loaded.
 *
 *   php tools/refactoring/model-resources.php [--apply] app domain
 */

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

final class ModelResourceWriter extends RefactoringTool
{
    /**
     * The relation types that hold many records.
     */
    private const array MANY = [
        HasMany::class,
        MorphMany::class,
        BelongsToMany::class,
        HasManyThrough::class,
    ];

    /**
     * Each resource class with the model that makes it.
     *
     * @var array<string, string>
     */
    private array $modelOfResource = [];

    public function __construct()
    {
        foreach (ModelFileList::all() as $path) {
            $model = self::classIn($path);
            $resource = $model === null ? null : self::resourceOf($model);

            if ($resource !== null) {
                $this->modelOfResource[$resource] = $model;
            }
        }
    }

    /**
     * @return list<SourceEdit>
     */
    protected function editsOf(ParsedFile $file): array
    {
        $class = new NodeFinder()->findFirstInstanceOf($file->statements, Stmt\Class_::class);
        $name = $class?->namespacedName?->toString();
        $model = $name === null ? null : ($this->modelOfResource[$name] ?? null);
        $isModel = $model !== null && is_a($model, JournalModel::class, true);
        $constructor = $class?->getMethod('__construct');

        if (! $isModel || $constructor === null || $constructor->params === []) {
            return [];
        }

        $relations = $this->relationsOf($model, $name, $file);
        $columns = array_values(array_filter($constructor->params, self::isColumn(...)));

        return [
            self::parametersEdit($file, $constructor, $columns, $relations),
            ...self::commentEdits($file, $constructor, $relations),
            ...$this->importsFor($file, $name, $relations),
        ];
    }

    /**
     * The model's relations by name, each as the related resource and whether it holds many; a relation whose related
     * model has no resource, or whose name a column already takes, is left for a hand fix.
     *
     * @param  class-string<JournalModel>  $model
     * @return array<string, array{resource: string, model: string, many: bool}>
     */
    private function relationsOf(string $model, string $resourceClass, ParsedFile $file): array
    {
        $reflected = new ReflectionClass($model);
        $record = $reflected->newInstanceWithoutConstructor();
        $relations = [];

        foreach ($reflected->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $returned = $method->getReturnType();
            $isRelation = $returned instanceof ReflectionNamedType && is_a($returned->getName(), Relation::class, true)
                && ! is_a($returned->getName(), MorphTo::class, true) && $method->getNumberOfRequiredParameters() === 0
                && ! $method->isStatic();

            if (! $isRelation) {
                continue;
            }

            $relation = $record->{$method->getName()}();
            $resource = self::resourceOf($relation->getRelated()::class);

            if ($resource === null) {
                $this->leaveForHand($file, "{$model}::{$method->getName()}() leads to a model with no resource");

                continue;
            }

            $related = $relation->getRelated()::class;
            $holdsMany = self::holdsMany($relation);
            $canNameModel = $holdsMany || self::canName($resourceClass, $related);

            if (! self::canName($resourceClass, $resource) || ! $canNameModel) {
                continue;
            }

            $relations[$method->getName()] = [
                'resource' => $resource,
                'model' => $related,
                'many' => $holdsMany,
            ];
        }

        ksort($relations);

        return $relations;
    }

    /**
     * The edit that writes the constructor's parameters: the columns as they stand, then each relation.
     *
     * @param  list<Param>  $columns
     * @param  array<string, array{resource: string, model: string, many: bool}>  $relations
     */
    private static function parametersEdit(ParsedFile $file, Stmt\ClassMethod $constructor, array $columns, array $relations): SourceEdit
    {
        $parameters = $constructor->params;
        $start = $parameters[0]->getStartFilePos();
        $last = $parameters[count($parameters) - 1];
        $end = $last->getEndFilePos() + 1;
        $kept = array_map(static fn (Param $parameter) => self::sourceOf($file, $parameter), $columns);
        $written = array_map(self::relationParameter(...), array_keys($relations), $relations);
        $list = implode(",\n        ", [...$kept, ...$written]);
        $hasTrailingComma = $file->code[$end] === ',';

        return SourceEdit::between($start, $hasTrailingComma ? $end + 1 : $end, "{$list},");
    }

    /**
     * The edit that documents each to-many relation's items on the constructor, keeping its other lines and dropping
     * the lines it wrote for the relations before.
     *
     * @param  array<string, array{resource: string, model: string, many: bool}>  $relations
     * @return list<SourceEdit>
     */
    private static function commentEdits(ParsedFile $file, Stmt\ClassMethod $constructor, array $relations): array
    {
        $written = array_map(self::documentedLine(...), array_keys($relations), $relations);
        $comment = $constructor->getDocComment();

        if ($comment === null) {
            $start = $constructor->getStartFilePos();

            if ($written === []) {
                return [];
            }

            return [SourceEdit::inserting($start, self::commentOf($written)."\n    ")];
        }

        $kept = array_filter(self::innerLinesOf($comment->getText()), static fn (string $line) => ! self::documentsAny($line, $relations));
        $lines = [
            ...$kept,
            ...$written,
        ];
        $start = $comment->getStartFilePos();
        $text = $lines === [] ? '' : self::commentOf($lines);

        return [SourceEdit::between($start, $comment->getEndFilePos() + 1, $text)];
    }

    /**
     * @param  array{resource: string, model: string, many: bool}  $relation
     */
    private static function documentedLine(string $name, array $relation): string
    {
        $short = class_basename($relation['resource']);

        if ($relation['many']) {
            return "@param  Collection<int, {$short}>  \${$name}";
        }

        return "@param  RelatedResource<{$short}>  \${$name}";
    }

    /**
     * @param  list<string>  $lines
     */
    private static function commentOf(array $lines): string
    {
        $body = implode('', array_map(static fn (string $line) => "\n     *".($line === '' ? '' : " {$line}"), $lines));

        return "/**{$body}\n     */";
    }

    /**
     * The comment's lines without the opening, the closing and the leading stars.
     *
     * @return list<string>
     */
    private static function innerLinesOf(string $comment): array
    {
        $lines = preg_split('/\R/', $comment) ?: [];
        $inner = array_slice($lines, 1, -1);

        return array_map(static fn (string $line) => trim((string) preg_replace('/^\s*\* ?/', '', $line)), $inner);
    }

    /**
     * @param  array<string, array{resource: string, model: string, many: bool}>  $relations
     */
    private static function documentsAny(string $line, array $relations): bool
    {
        $isWrittenShape = preg_match('/^@param\s+(Collection<int, \w+Resource>|RelatedResource<\w+Resource>)\s+\$\w+$/', $line) === 1;

        return $isWrittenShape || array_any(array_keys($relations), static fn (string $name) => preg_match('/^@param\s.*\$'.$name.'\b/', $line) === 1);
    }

    /**
     * @param  array{resource: string, model: string, many: bool}  $relation
     */
    private static function relationParameter(string $name, array $relation): string
    {
        $short = class_basename($relation['resource']);

        if ($relation['many']) {
            return "#[DataCollectionOf({$short}::class)]\n        public readonly Collection \${$name} = new Collection()";
        }

        $model = class_basename($relation['model']);

        return "#[RelatedResourceOf({$model}::class)]\n        public readonly RelatedResource \${$name} = new RelatedResource()";
    }

    /**
     * @param  array<string, array{resource: string, model: string, many: bool}>  $relations
     * @return list<SourceEdit>
     */
    private function importsFor(ParsedFile $file, string $resource, array $relations): array
    {
        if ($relations === []) {
            return [];
        }

        $namespace = substr($resource, 0, (int) strrpos($resource, '\\'));
        $holdsMany = array_column($relations, 'many');
        $singleRelations = array_filter($relations, static fn (array $relation) => ! $relation['many']);
        $single = $singleRelations === [] ? [] : [
            RelatedResource::class,
            RelatedResourceOf::class,
            ...array_column($singleRelations, 'model'),
        ];
        $many = in_array(true, $holdsMany, true) ? [
            Collection::class,
            DataCollectionOf::class,
        ] : [];
        $edits = [];

        foreach ([
            ...array_column($relations, 'resource'),
            ...$single,
            ...$many,
        ] as $class) {
            $isSameNamespace = substr($class, 0, (int) strrpos($class, '\\')) === $namespace;

            if (! $isSameNamespace) {
                array_push($edits, ...$this->importEdits($file, $class));
            }
        }

        return array_values(array_unique($edits, SORT_REGULAR));
    }

    /**
     * Whether one resource may name the other: core never names a domain, and a domain names only core, itself and
     * the domains it requires.
     */
    private static function canName(string $naming, string $resource): bool
    {
        $domains = app(DomainRegistry::class);
        $named = $domains->ownerOfClass($resource);

        if ($named->isEmpty()) {
            return true;
        }

        $owner = $domains->ownerOfClass($naming);

        return $owner->isDefined()
            && ($owner->get()->className() === $named->get()->className() || $owner->get()->requiresDomain($named->get()));
    }

    /**
     * @param  Relation<JournalModel, JournalModel, mixed>  $relation
     */
    private static function holdsMany(Relation $relation): bool
    {
        return array_any(self::MANY, static fn (string $type) => $relation instanceof $type);
    }

    /**
     * Whether the parameter is a column: not a relation the tool wrote, which is a Collection under #[DataCollectionOf]
     * or a resource that may be Optional.
     */
    private static function isColumn(Param $parameter): bool
    {
        $type = $parameter->type instanceof UnionType ? $parameter->type->types : [$parameter->type];
        $names = array_map(static fn ($member) => $member instanceof Name ? $member->getLast() : '', $type);
        $isOptional = in_array('Optional', $names, true) || in_array('OptionalRelation', $names, true);
        $isOptionalResource = $isOptional && array_any($names, static fn (string $name) => str_ends_with($name, 'Resource'));
        $isCollection = $names === ['Collection'] && $parameter->attrGroups !== [];
        $isRelatedResource = $names === ['RelatedResource'];

        return ! $isOptionalResource && ! $isCollection && ! $isRelatedResource;
    }

    private static function sourceOf(ParsedFile $file, Param $parameter): string
    {
        $start = $parameter->getStartFilePos();

        return substr($file->code, $start, $parameter->getEndFilePos() - $start + 1);
    }

    private static function nameOf(Param $parameter): string
    {
        if ($parameter->var instanceof Variable && is_string($parameter->var->name)) {
            return $parameter->var->name;
        }

        return '';
    }

    /**
     * The resource the model makes, read from what its asResource() returns; none for a class that is no model.
     */
    private static function resourceOf(string $model): string|null
    {
        if (! is_a($model, JournalModel::class, true)) {
            return null;
        }

        $returned = new ReflectionMethod($model, 'asResource')->getReturnType();

        if ($returned instanceof ReflectionNamedType) {
            return $returned->getName();
        }

        return null;
    }

    /**
     * The class a model file declares, read from its namespace and class lines.
     */
    private static function classIn(string $path): string|null
    {
        $code = (string) file_get_contents($path);
        $hasNamespace = preg_match('/^namespace\s+([^;]+);/m', $code, $namespace) === 1;
        $hasClass = preg_match('/^(?:final\s+|abstract\s+)*(?:readonly\s+)?class\s+(\w+)/m', $code, $class) === 1;

        if ($hasNamespace && $hasClass) {
            return "{$namespace[1]}\\{$class[1]}";
        }

        return null;
    }
}

exit(new ModelResourceWriter()->run($_SERVER['argv'] ?? []));
