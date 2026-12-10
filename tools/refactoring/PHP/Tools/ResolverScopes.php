<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use App\Models\Support\Concerns\HasCreatedScopes;
use App\Models\Support\Concerns\HasUpdatedScopes;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;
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
 * Fixes what ResolverShapeTest finds of scopes by name: writes each model resolver's trait of scopes by name: per
 * #[Scope] method of its model a static scopeX building a ClosureScope that binds each value by its parameter's name, a
 * constant X naming it, so that #[Scoped(InboxResolver::ATTACHED_TO)] reads it, and a narrowing x(...$values) the
 * resolver does not declare itself, so that a handler writes $this->links->between($first, $second)->resolve().
 */
final class ResolverScopes extends RefactorTool
{
    private BuilderFactory $factory;

    private CodebaseTree $tree;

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
        $scopes = $model === null ? [] : $this->scopesOf($model, $model);
        $relations = $model === null ? [] : $this->relationNarrowingsOf($model);

        if ($scopes === [] && $relations === []) {
            return;
        }

        $trait = self::traitNameOf($class);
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
        $summary = '/**'."\n".' * The scopes of '.class_basename($resolver).' by name, written by php tools/refactor resolver-scopes.'."\n".' *'."\n".' * @code-commandments-generated'."\n".' */';
        $builder = $this->factory->trait(class_basename($trait))->setDocComment(new Doc($summary));

        foreach ($scopes as $scope) {
            $builder->addStmt($this->constantOf($scope));
        }

        foreach ($scopes as $scope) {
            $builder->addStmt($this->methodOf($scope));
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

    private function constantOf(Stmt\ClassMethod $scope): Stmt\ClassConst
    {
        $name = Str::upper(Str::snake($scope->name->toString()));
        $callable = new Expr\StaticCall(new Node\Name('self'), self::methodNameOf($scope), [new Node\VariadicPlaceholder()]);

        $constant = $this->factory->classConst($name, $callable)->makePublic()->setType($this->nameFor(Closure::class));
        $values = array_slice($scope->params, 1);

        if ($values !== []) {
            $constant->setDocComment(new Doc(self::valueCommentOf($values)));
        }

        return $constant->getNode();
    }

    /**
     * The doc comment that names the scope's values in order, for the IDE to show where the constant is used.
     *
     * @param  list<Node\Param>  $values
     */
    private static function valueCommentOf(array $values): string
    {
        $named = array_map(static fn (Node\Param $value) => self::nameOf($value).' ('.self::typeTextOf($value->type).')', $values);
        $listed = count($named) === 1 ? $named[0] : implode(', ', array_slice($named, 0, -1)).' and '.end($named);

        return "/**\n * Reads {$listed} from the handler's input.\n * Give other properties right after the constant, in this order.\n */";
    }

    private static function typeTextOf(Node|null $type): string
    {
        return match (true) {
            $type instanceof Node\NullableType => '?'.self::typeTextOf($type->type),
            $type instanceof Node\UnionType => implode('|', array_map(self::typeTextOf(...), $type->types)),
            $type instanceof Node\IntersectionType => implode('&', array_map(self::typeTextOf(...), $type->types)),
            $type instanceof Node\Name => class_basename($type->toString()),
            $type instanceof Node\Identifier => $type->toString(),
            default => 'mixed',
        };
    }

    private function methodOf(Stmt\ClassMethod $scope): Stmt\ClassMethod
    {
        $values = array_slice($scope->params, 1);
        $query = new Node\Param(new Expr\Variable('query'), null, $this->nameFor(JournalBuilder::class));
        $arguments = array_map(self::argumentOf(...), $values);
        $call = new Expr\MethodCall(new Expr\Variable('query'), $scope->name->toString(), $arguments);
        $parameters = [
            $query,
            ...array_map($this->closureParameterOf(...), $values),
        ];
        $closure = new Expr\ArrowFunction(['static' => true, 'params' => $parameters, 'expr' => $call]);
        $binds = array_map(self::bindOf(...), $values);
        $scopeClass = $this->nameFor(ClosureScope::class);

        $method = $this->factory->method(self::methodNameOf($scope))
            ->makePublic()
            ->makeStatic()
            ->setReturnType($scopeClass)
            ->addStmt(new Stmt\Return_(new Expr\New_($scopeClass, [new Node\Arg($closure), ...$binds])));

        if ($values === []) {
            return $method->getNode();
        }

        $proxy = $this->nameFor(PropertyTarget::class);

        return $method->addParam($this->factory->param('input')->setType($proxy))
            ->setDocComment(new Doc('/**'."\n".' * @param  PropertyTarget<object>  $input'."\n".' */'))
            ->getNode();
    }

    /**
     * The resolver method that narrows it to the scope with the values the caller passes: $links->between($a, $b).
     */
    private function narrowingOf(Stmt\ClassMethod $scope): Stmt\ClassMethod
    {
        $values = array_slice($scope->params, 1);
        $query = new Node\Param(new Expr\Variable('query'), null, $this->nameFor(JournalBuilder::class));
        $arguments = array_map(self::argumentOf(...), $values);
        $call = new Expr\MethodCall(new Expr\Variable('query'), $scope->name->toString(), $arguments);
        $parameters = [
            $query,
            ...array_map($this->closureParameterOf(...), $values),
        ];
        $closure = new Expr\ArrowFunction(['static' => true, 'params' => $parameters, 'expr' => $call]);
        $scoped = new Expr\New_($this->nameFor(ClosureScope::class), [new Node\Arg($closure), ...$arguments]);
        $narrowed = new Expr\MethodCall(new Expr\Variable('this'), 'within', [new Node\Arg($scoped)]);

        return $this->factory->method($scope->name->toString())
            ->makePublic()
            ->addParams(array_map($this->closureParameterOf(...), $values))
            ->setReturnType('static')
            ->addStmt(new Stmt\Return_($narrowed))
            ->getNode();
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
            ->getNode();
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

    private static function methodNameOf(Stmt\ClassMethod $scope): string
    {
        return 'scope'.Str::ucfirst($scope->name->toString());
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

    private static function bindOf(Node\Param $value): Node\Arg
    {
        return new Node\Arg(new Expr\PropertyFetch(new Expr\Variable('input'), self::nameOf($value)));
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
