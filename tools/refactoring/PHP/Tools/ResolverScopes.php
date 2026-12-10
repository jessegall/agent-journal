<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Concerns\HasCreatedScopes;
use App\Models\Support\Concerns\HasUpdatedScopes;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\ClosureScope;
use App\Support\Resolver\Scopes\RefusingClosureScope;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Support\Str;
use PhpParser\BuilderFactory;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\PrettyPrinter\Standard;
use RuntimeException;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\ModelRelations;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Writes each model resolver's narrowings (doc 279) into its generated trait: of<Relation>/for<Model> for its model's
 * relations to root models, and a narrowing of the same name for each time scope and each scope the model marks
 * #[ResolverNarrowing], so a handler writes $this->links->between($first, $second)->resolve().
 */
final class ResolverScopes extends RefactorTool
{
    /**
     * The scopes of time every resolver whose model has the columns narrows by.
     */
    private const array TIME_SCOPES = [
        'createdBefore',
        'createdAfter',
        'oldestFirst',
        'newestFirst',
        'updatedSince',
    ];

    private BuilderFactory $factory;

    private CodebaseTree $tree;

    /**
     * The model of the resolver being written.
     */
    private string $model = '';

    /**
     * What a narrowing of the resolver being written returns, as the editor reads it: TaskResolver<T>.
     */
    private string $narrowedType = '';

    /**
     * The classes the trait in hand imports, by short name.
     *
     * @var array<string, string>
     */
    private array $imports = [];

    // ----------[ Steps ]----------

    public function __construct()
    {
        $this->factory = new BuilderFactory();
    }

    protected function steps(): array
    {
        return [
            $this->writeScopeTraits(...),
        ];
    }

    /**
     * Writes the scopes trait of every model resolver whose model has scopes, and makes the resolver use it.
     */
    private function writeScopeTraits(CodebaseTree $tree): void
    {
        $this->tree = $tree;

        foreach ($tree->files('Resolver') as $file) {
            $resolver = $this->resolverIn($file);

            if ($resolver !== null) {
                $this->writeTraitFor($file, $resolver);
            }
        }
    }

    private function writeTraitFor(TreeFile $file, Stmt\Class_ $resolver): void
    {
        $class = $resolver->namespacedName?->toString() ?? '';
        $model = $this->modelClassOf($class);
        $this->model = $model ?? '';
        $scopes = $model === null ? [] : array_values(array_filter($this->scopesOf($model, $model), self::isResolverNarrowing(...)));
        $relations = $model === null ? [] : $this->relationNarrowingsOf($model);

        $trait = self::traitNameOf($class);
        $this->narrowedType = self::narrowedTypeOf($resolver);
        $taken = $this->takenMethodsOf($resolver);
        $statements = $this->traitStatements($class, $trait, $scopes, $relations, $taken);
        $this->addTrait(self::traitPathOf($file->path, $class), $trait, $statements);

        if (self::usesTrait($resolver, $trait)) {
            return;
        }

        array_unshift($resolver->stmts, new Stmt\TraitUse([new Node\Name(class_basename($trait))]));
        $file->import($trait);
        $file->markChanged();
    }

    /**
     * Adds the trait's file, unless the trait already stands in the file as it would be written.
     *
     * @param  list<Stmt>  $statements
     */
    private function addTrait(string $path, string $trait, array $statements): void
    {
        // The trait as it stands may be laid out by the formatters, so its tree is compared, never its text.
        $written = $this->tree->declaringFileOf($trait);
        $printer = new Standard();

        if ($written !== null && $printer->prettyPrintFile($written->statements) === $printer->prettyPrintFile($statements)) {
            return;
        }

        $this->tree->addFile($path, $statements);
    }

    private function resolverIn(TreeFile $file): Stmt\Class_|null
    {
        foreach ($file->nodesOf(Stmt\Class_::class) as $class) {
            if (! $class->isAbstract() && $this->extendsModelResolver($class)) {
                return $class;
            }
        }

        return null;
    }

    /**
     * The #[Scope] methods of the class, its traits and its parents below the framework, read from their syntax trees;
     * a method the class itself declares wins over one of the same name further down.
     *
     * @return list<Stmt\ClassMethod>
     */
    private function scopesOf(string $class, string $model): array
    {
        $declaration = $this->hasColumnsOf($class, $model) ? $this->declarationOf($class) : null;

        if ($declaration === null) {
            return [];
        }

        $scopes = [];

        foreach (array_filter($declaration->getMethods(), self::isScope(...)) as $method) {
            self::assertNotNamedForRelation($declaration, $method, $class);

            if (! self::isLoadingScope($method)) {
                $scopes[$method->name->toLowerString()] = $method;
            }
        }

        foreach ($this->ancestorsOf($declaration) as $ancestor) {
            foreach ($this->scopesOf($ancestor, $model) as $method) {
                $scopes[$method->name->toLowerString()] ??= $method;
            }
        }

        return array_values($scopes);
    }

    /**
     * Whether the scope only loads a relationship for a query outside its model: a resolver loads with #[Load], so such
     * a scope gets no constant.
     */
    private static function isLoadingScope(Stmt\ClassMethod $scope): bool
    {
        return str_starts_with($scope->name->toString(), 'loading');
    }

    /**
     * Refuses a scope named with<Relation> for one of the model's relationships: it reads like Eloquent's with(), which
     * loads. A scope that filters by the relationship is named having<Relation>; loading is #[Load] on the property.
     */
    private static function assertNotNamedForRelation(Stmt\ClassLike $declaration, Stmt\ClassMethod $scope, string $class): void
    {
        $name = $scope->name->toString();
        $relation = lcfirst(substr($name, 4));
        $isNamedForRelation = str_starts_with($name, 'with') && $relation !== '' && $declaration->getMethod($relation) !== null;

        if ($isNamedForRelation) {
            throw new RuntimeException("{$class}::{$name} is named for its relationship {$relation}: name a filter having".ucfirst($relation).', and load with #[Load].');
        }
    }

    /**
     * Whether the model has the column a shared scope trait reads: a model without timestamps has no created scopes.
     */
    private function hasColumnsOf(string $class, string $model): bool
    {
        $isShared = in_array($class, [HasCreatedScopes::class, HasUpdatedScopes::class], true);

        return ! $isShared || $this->usesTimestamps($model);
    }

    /**
     * Whether the model, or a class it extends, leaves the timestamps on: none of them sets $timestamps to false.
     */
    private function usesTimestamps(string $model): bool
    {
        $declaration = $this->declarationOf($model);

        if (! $declaration instanceof Stmt\Class_) {
            return true;
        }

        foreach ($declaration->getProperties() as $property) {
            $default = $property->props[0]->default;
            $isOff = $property->props[0]->name->toString() === 'timestamps'
                && $default instanceof Expr\ConstFetch && $default->name->toLowerString() === 'false';

            if ($isOff) {
                return false;
            }
        }

        return $declaration->extends === null || $this->usesTimestamps(CodebaseTree::resolvedNameOf($declaration->extends));
    }

    private function declarationOf(string $class): Stmt\ClassLike|null
    {
        return $this->tree->classDeclaration($class);
    }

    /**
     * The traits a class uses and the class it extends, leaving out the framework's own.
     *
     * @return list<string>
     */
    private function ancestorsOf(Stmt\ClassLike $declaration): array
    {
        $names = [];

        foreach ($declaration->getTraitUses() as $use) {
            array_push($names, ...array_map(CodebaseTree::resolvedNameOf(...), $use->traits));
        }

        if ($declaration instanceof Stmt\Class_ && $declaration->extends !== null) {
            $names[] = CodebaseTree::resolvedNameOf($declaration->extends);
        }

        return array_values(array_filter($names, self::isProjectClass(...)));
    }

    private static function isProjectClass(string $class): bool
    {
        return str_starts_with($class, 'App\\') || str_starts_with($class, 'Domain\\');
    }

    /**
     * Whether the scope is a narrowing of its model's resolver: one of the time scopes every resolver has, or one the
     * model marks #[ResolverNarrowing] (doc 279).
     */
    private static function isResolverNarrowing(Stmt\ClassMethod $scope): bool
    {
        $isTime = in_array($scope->name->toString(), self::TIME_SCOPES, true);

        foreach ($scope->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (CodebaseTree::resolvedNameOf($attribute->name) === ResolverNarrowing::class) {
                    return true;
                }
            }
        }

        return $isTime;
    }

    private static function isScope(Stmt\ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (CodebaseTree::resolvedNameOf($attribute->name) === Scope::class) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function traitNameOf(string $resolver): string
    {
        $namespace = Str::beforeLast($resolver, '\\');

        return $namespace.'\\Scopes\\'.class_basename($resolver).'Scopes';
    }

    private static function traitPathOf(string $resolverPath, string $resolver): string
    {
        return dirname($resolverPath).'/Scopes/'.class_basename($resolver).'Scopes.php';
    }

    private static function usesTrait(Stmt\Class_ $resolver, string $trait): bool
    {
        foreach ($resolver->getTraitUses() as $use) {
            foreach ($use->traits as $name) {
                if (CodebaseTree::resolvedNameOf($name) === $trait) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The statements of the trait: its strict types declaration and its namespace.
     *
     * @param  list<Stmt\ClassMethod>  $scopes
     * @param  array<string, array{string, string}>  $relations  each relation narrowing's relation and parameter, by name
     * @param  list<string>  $taken  the method names, in lower case, the resolver or its parent already declares
     * @return list<Stmt>
     */
    private function traitStatements(string $resolver, string $trait, array $scopes, array $relations, array $taken): array
    {
        $this->imports = [];
        $summary = '/**'."\n".' * The narrowings of '.class_basename($resolver).': its model\'s relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.'."\n".' *'."\n".' * @code-commandments-generated'."\n".' */';
        $builder = $this->factory->trait(class_basename($trait))->setDocComment(new Doc($summary));

        foreach ($this->standardReadsOf($taken) as $read) {
            $builder->addStmt($read);
        }

        foreach ($scopes as $scope) {
            if (! in_array($scope->name->toLowerString(), $taken, true)) {
                $builder->addStmt($this->narrowingOf($scope));
                $taken[] = $scope->name->toLowerString();
            }
        }

        foreach ($relations as $name => [$relation, $parameter]) {
            if (! in_array(strtolower($name), $taken, true)) {
                $builder->addStmt($this->relationNarrowingOf($name, $relation, $parameter));
            }
        }

        $namespace = $this->factory->namespace(Str::beforeLast($trait, '\\'));
        $imported = $this->imports;
        asort($imported);

        foreach ($imported as $class) {
            $namespace->addStmt($this->factory->use($class));
        }

        $strict = new Stmt\Declare_([new Node\DeclareItem('strict_types', new Node\Scalar\Int_(1))]);

        return [
            $strict,
            $namespace->addStmt($builder)->getNode(),
        ];
    }

    /**
     * The resolver method that narrows it to the scope with the values the caller passes: $links->between($a, $b).
     */
    private function narrowingOf(Stmt\ClassMethod $scope): Stmt\ClassMethod
    {
        $values = array_slice($scope->params, 1);
        $query = new Node\Param(new Expr\Variable('query'), null, $this->nameFor(JournalBuilder::class));
        $arguments = array_map(self::argumentOf(...), $values);
        // Laravel's scopes() applies the model's named scope, so the call reads the same on every model's builder.
        $scopeValues = new Expr\Array_(array_map(static fn (Node\Arg $argument) => new Node\ArrayItem($argument->value), $arguments));
        $named = new Expr\Array_([new Node\ArrayItem($scopeValues, new Node\Scalar\String_($scope->name->toString()))]);
        $call = new Expr\MethodCall(new Expr\Variable('query'), 'scopes', [new Node\Arg($named)]);
        $parameters = [
            $query,
            ...array_map($this->closureParameterOf(...), $values),
        ];
        $closure = new Expr\ArrowFunction(['static' => true, 'params' => $parameters, 'expr' => $call]);
        $scoped = new Expr\New_($this->nameFor(ClosureScope::class), [new Node\Arg($closure), ...$arguments]);
        $refusal = 'missing'.ucfirst($scope->name->toString());

        // A model that names the refusal for finding nothing by this scope gives it, such as DocumentMissing.
        if ($this->methodNamed($this->model, $refusal) !== null) {
            $refused = new Expr\StaticCall($this->nameFor($this->model), $refusal, $arguments);
            $refusing = new Expr\ArrowFunction(['static' => true, 'expr' => $refused]);
            $scoped = new Expr\New_($this->nameFor(RefusingClosureScope::class), [new Node\Arg($scoped), new Node\Arg($refusing)]);
        }

        $narrowed = new Expr\MethodCall(new Expr\Variable('this'), 'within', [new Node\Arg($scoped)]);

        $method = $this->factory->method($scope->name->toString())
            ->makePublic()
            ->addParams(array_map($this->closureParameterOf(...), $values))
            ->setReturnType('static')
            ->addStmt(new Stmt\Return_($narrowed));
        $method->setDocComment($this->narrowingDoc(self::valueTypesOf($scope)));

        return $method->getNode();
    }

    /**
     * The scope's @param lines for its values, its query left out, as the narrowing documents them.
     *
     * @return list<string>
     */
    private static function valueTypesOf(Stmt\ClassMethod $scope): array
    {
        $text = $scope->getDocComment()?->getText() ?? '';
        preg_match_all('/^\s*\*\s*(@param\s+.+\$(\w+).*)$/m', $text, $matches, PREG_SET_ORDER);
        $lines = [];

        foreach ($matches as $match) {
            // A type naming a class is written in the model's file, whose imports the trait does not share.
            $namesClass = preg_match('/[A-Z]\w*/', Str::before($match[1], '$')) === 1;

            if ($match[2] !== 'query' && ! $namesClass) {
                $lines[] = '     * '.trim($match[1]);
            }
        }

        return $lines;
    }

    /**
     * The resolver method that narrows it to the records reaching one record through a relation of the model:
     * $sessions->ofAgent($agentId) for a belongsTo, $inboxes->forUser($userId) for any other relation.
     */
    private function relationNarrowingOf(string $name, string $relation, string $parameter): Stmt\ClassMethod
    {
        $value = new Node\Param(new Expr\Variable($parameter), null, new Node\Identifier('string'));
        $query = new Node\Param(new Expr\Variable('query'), null, $this->nameFor(JournalBuilder::class));
        $relationName = new Node\Arg(new Node\Scalar\String_($relation));
        $call = new Expr\MethodCall(new Expr\Variable('query'), 'whereRelatedKey', [
            $relationName,
            new Node\Arg(new Expr\Variable($parameter)),
        ]);
        $closure = new Expr\ArrowFunction(['static' => true, 'params' => [$query, $value], 'expr' => $call]);
        $scoped = new Expr\New_($this->nameFor(ClosureScope::class), [
            new Node\Arg($closure),
            new Node\Arg(new Expr\Variable($parameter)),
        ]);
        $narrowed = new Expr\MethodCall(new Expr\Variable('this'), 'within', [new Node\Arg($scoped)]);

        return $this->factory->method($name)
            ->makePublic()
            ->addParam($value)
            ->setReturnType('static')
            ->addStmt(new Stmt\Return_($narrowed))
            ->setDocComment($this->narrowingDoc([]))
            ->getNode();
    }

    /**
     * A narrowing's doc: its value types, then the resolver's own type for the editor, which keeps a template through
     * a named class but not through static, and static for PHPStan, as the narrowing returns a narrowed copy.
     *
     * @param  list<string>  $valueTypes
     */
    private function narrowingDoc(array $valueTypes): Doc
    {
        $returns = [
            "     * @return {$this->narrowedType}",
            '     *',
            '     * @phpstan-return static',
        ];
        $lines = $valueTypes === [] ? $returns : [...$valueTypes, ...$returns];

        return new Doc("/**\n".implode("\n", $lines)."\n     */");
    }

    /**
     * The reads every resolver chains, each a typed door to the model resolver's own: byId, byIds, locked and
     * ignoringMissing, left out where the resolver or its parent already has them.
     *
     * @param  list<string>  $taken
     * @return list<Stmt\ClassMethod>
     */
    private function standardReadsOf(array $taken): array
    {
        $id = new Node\Param(new Expr\Variable('id'), null, new Node\Identifier('string'));
        $ids = new Node\Param(new Expr\Variable('ids'), null, new Node\Identifier('array'));
        $lockType = $this->nameFor(ReadLock::class);
        $updateLock = new Expr\ClassConstFetch($lockType, 'Update');
        $mode = new Node\Param(new Expr\Variable('mode'), $updateLock, $lockType);
        $reads = [
            'byId' => [[$id], 'narrowedToId', [], 'This reader narrowed to the record with the id: $this->inbox->byId($command->inboxId).'],
            'byIds' => [[$ids], 'narrowedToIds', ['     * @param  list<string>  $ids'], 'This reader narrowed to the records with the ids.'],
            'locked' => [[$mode], 'lockedCopy', [], 'This reader reading its records under the lock.'],
            'ignoringMissing' => [[], 'copyIgnoringMissing', [], 'This reader skipping the ids no record has.'],
        ];
        $methods = [];

        foreach ($reads as $name => [$parameters, $door, $valueTypes, $summary]) {
            if (in_array(strtolower($name), $taken, true)) {
                continue;
            }

            $arguments = array_map(static fn (Node\Param $parameter) => new Node\Arg($parameter->var), $parameters);
            $call = new Expr\MethodCall(new Expr\Variable('this'), $door, $arguments);
            $doc = $this->narrowingDoc($valueTypes)->getText();
            $documented = str_replace("/**\n", "/**\n     * {$summary}\n     *\n", $doc);
            $methods[] = $this->factory->method($name)
                ->makePublic()
                ->addParams($parameters)
                ->setReturnType('static')
                ->addStmt(new Stmt\Return_($call))
                ->setDocComment(new Doc($documented))
                ->getNode();
        }

        return $methods;
    }

    /**
     * The resolver's class with its templates, as its narrowings name what they return: TaskResolver<T>.
     */
    private static function narrowedTypeOf(Stmt\Class_ $resolver): string
    {
        $doc = $resolver->getDocComment()?->getText() ?? '';
        preg_match_all('/@template(?:-covariant)?\s+(\w+)/', $doc, $matches);
        $name = $resolver->name?->toString() ?? 'static';

        return $matches[1] === [] ? $name : $name.'<'.implode(', ', $matches[1]).'>';
    }

    /**
     * The narrowings the model's plain relations to root models give, by name: of<Relation> for a belongsTo, the model
     * holding the key; for<Model> for any other, named after its relation when the model has two to that model.
     *
     * @return array<string, array{string, string}> each narrowing's relation and parameter
     */
    private function relationNarrowingsOf(string $model): array
    {
        $relations = array_values(array_filter($this->relationsOf($model), fn (array $relation): bool => $this->isRootModel($relation[2])));
        $counts = [];

        foreach ($relations as [, $kind, $related]) {
            $counts[$related] = ($counts[$related] ?? 0) + ($kind === 'belongsTo' ? 0 : 1);
        }

        $narrowings = [];

        foreach ($relations as [$method, $kind, $related]) {
            $short = class_basename($related);
            $isPlain = $counts[$related] === 1 || in_array($method, [
                lcfirst($short),
                Str::plural(lcfirst($short)),
            ], true);
            $forName = $isPlain ? 'for'.$short : 'for'.ucfirst($method);
            $name = $kind === 'belongsTo' ? 'of'.ucfirst($method) : $forName;
            $parameter = $kind === 'belongsTo' ? $method.'Id' : lcfirst($short).'Id';
            $narrowings[$name] ??= [
                $method,
                $parameter,
            ];
        }

        return $narrowings;
    }

    /**
     * The plain relations a model declares itself or inherits from a model class of the project.
     *
     * @return list<array{string, string, string, list<string>}>
     */
    private function relationsOf(string $model): array
    {
        $declaration = $this->declarationOf($model);

        if (! $declaration instanceof Stmt\Class_) {
            return [];
        }

        $parent = $declaration->extends === null ? '' : CodebaseTree::resolvedNameOf($declaration->extends);
        $inherited = self::isProjectClass($parent) ? $this->relationsOf($parent) : [];

        return [
            ...ModelRelations::of($declaration),
            ...$inherited,
        ];
    }

    /**
     * Whether the model, or a model class it extends, is marked a root model.
     */
    private function isRootModel(string $model): bool
    {
        $declaration = $this->declarationOf($model);

        if (! $declaration instanceof Stmt\Class_) {
            return false;
        }

        foreach ($declaration->implements as $interface) {
            if (CodebaseTree::resolvedNameOf($interface) === RootModel::class) {
                return true;
            }
        }

        return $declaration->extends !== null && $this->isRootModel(CodebaseTree::resolvedNameOf($declaration->extends));
    }

    /**
     * The method names, in lower case, the resolver itself or its parent declares, which a narrowing never takes.
     *
     * @return list<string>
     */
    private function takenMethodsOf(Stmt\Class_ $resolver): array
    {
        $own = array_map(self::lowerNameOf(...), $resolver->getMethods());
        $inherited = $resolver->extends === null ? [] : $this->publicMethodsOf(CodebaseTree::resolvedNameOf($resolver->extends));

        return array_values(array_unique([...$own, ...$inherited]));
    }

    /**
     * The public method names, in lower case, a class declares, takes from its traits or inherits.
     *
     * @return list<string>
     */
    private function publicMethodsOf(string $class): array
    {
        $declaration = $this->declarationOf($class);

        if ($declaration === null) {
            return [];
        }

        $names = [];

        foreach ($declaration->getMethods() as $method) {
            if ($method->isPublic()) {
                $names[] = $method->name->toLowerString();
            }
        }

        foreach ($declaration->getTraitUses() as $use) {
            foreach ($use->traits as $trait) {
                array_push($names, ...$this->publicMethodsOf(CodebaseTree::resolvedNameOf($trait)));
            }
        }

        if ($declaration instanceof Stmt\Class_ && $declaration->extends !== null) {
            array_push($names, ...$this->publicMethodsOf(CodebaseTree::resolvedNameOf($declaration->extends)));
        }

        return $names;
    }

    /**
     * Whether the class extends the model resolver, through the classes of the project.
     */
    private function extendsModelResolver(Stmt\Class_ $class): bool
    {
        if ($class->extends === null) {
            return false;
        }

        $parent = CodebaseTree::resolvedNameOf($class->extends);
        $declaration = $this->declarationOf($parent);

        return $parent === ModelResolver::class
            || $declaration instanceof Stmt\Class_ && $this->extendsModelResolver($declaration);
    }

    /**
     * The model a resolver reads: the class its modelClass() names, declared by the resolver, a trait or a parent.
     */
    private function modelClassOf(string $resolver): string|null
    {
        $method = $this->methodNamed($resolver, 'modelClass');
        $return = $method?->stmts[0] ?? null;
        $fetch = $return instanceof Stmt\Return_ ? $return->expr : null;

        if ($fetch instanceof Expr\ClassConstFetch && $fetch->class instanceof Node\Name) {
            return CodebaseTree::resolvedNameOf($fetch->class);
        }

        return null;
    }

    /**
     * The method a class declares, takes from a trait or inherits from a class of the project.
     */
    private function methodNamed(string $class, string $name): Stmt\ClassMethod|null
    {
        $declaration = $this->declarationOf($class);
        $found = $declaration?->getMethod($name);

        if ($declaration === null || $found !== null) {
            return $found;
        }

        foreach ($declaration->getTraitUses() as $use) {
            foreach ($use->traits as $trait) {
                $found ??= $this->methodNamed(CodebaseTree::resolvedNameOf($trait), $name);
            }
        }

        if ($found === null && $declaration instanceof Stmt\Class_ && $declaration->extends !== null) {
            return $this->methodNamed(CodebaseTree::resolvedNameOf($declaration->extends), $name);
        }

        return $found;
    }

    private static function lowerNameOf(Stmt\ClassMethod $method): string
    {
        return $method->name->toLowerString();
    }

    /**
     * The short name of a class, imported into the trait; a class whose short name another class took stays whole.
     */
    private function nameFor(string $class): Node\Name
    {
        $short = class_basename($class);
        $taken = $this->imports[$short] ?? $class;

        if ($taken !== $class) {
            return new Node\Name\FullyQualified($class);
        }

        $this->imports[$short] = $class;

        return new Node\Name($short);
    }

    /**
     * The scope parameter's type with its class names imported.
     */
    private function typeFor(Node|null $type): Node|null
    {
        return match (true) {
            $type instanceof Node\NullableType => new Node\NullableType($this->typeFor($type->type)),
            $type instanceof Node\UnionType => new Node\UnionType(array_map($this->typeFor(...), $type->types)),
            $type instanceof Node\IntersectionType => new Node\IntersectionType(array_map($this->typeFor(...), $type->types)),
            $type instanceof Node\Name && ! $type->isSpecialClassName() => $this->nameFor(CodebaseTree::resolvedNameOf($type)),
            default => $type,
        };
    }

    private static function argumentOf(Node\Param $value): Node\Arg
    {
        return new Node\Arg(new Expr\Variable(self::nameOf($value)));
    }

    private function closureParameterOf(Node\Param $value): Node\Param
    {
        $type = $this->typeFor($value->type);

        return new Node\Param(new Expr\Variable(self::nameOf($value)), $value->default, $type, variadic: $value->variadic);
    }

    private static function nameOf(Node\Param $value): string
    {
        if ($value->var instanceof Expr\Variable && is_string($value->var->name)) {
            return $value->var->name;
        }

        return 'value';
    }

    // ----------[ Tests ]----------

    /**
     * The resolver-scopes tool on a resolver whose model has one scope; nothing is written.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a resolver whose model has a scope uses a new trait holding the scope by name',
                        new ResolverScopes(),
                        [
                            'tests/Fixtures/RefactorTools/ResolverScopes/Memo.php',
                            'tests/Fixtures/RefactorTools/ResolverScopes/MemoResolver.php',
                        ],
                    ),
                ];
            }
        };
    }
}
