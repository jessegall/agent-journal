<?php

declare(strict_types=1);

use App\Models\Support\Concerns\HasCreatedScopes;
use App\Models\Support\Concerns\HasUpdatedScopes;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Support\Str;
use PhpParser\BuilderFactory;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\PrettyPrinter\Standard;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\RefactoringTool;
use Tools\Refactoring\SourceEdit;

/**
 * Writes each model resolver's trait of scopes by name: per #[Scope] method of its model a static scopeX building a
 * ClosureScope that binds each value by its parameter's name, and a constant X naming it, so that
 * #[Scoped(InboxResolver::ATTACHED_TO)] reads it.
 *
 *   php tools/refactoring/resolver-scopes.php [--apply] app domain
 */

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

final class ResolverScopeWriter extends RefactoringTool
{
    private BuilderFactory $factory;

    /**
     * The classes the trait in hand imports, by short name.
     *
     * @var array<string, string>
     */
    private array $imports = [];

    public function __construct()
    {
        $this->factory = new BuilderFactory();
    }

    /**
     * @return list<SourceEdit>
     */
    protected function editsOf(ParsedFile $file): array
    {
        $resolver = self::resolverIn($file);

        if ($resolver === null) {
            return [];
        }

        $class = $resolver->namespacedName?->toString() ?? '';
        $model = $class::modelClass();
        $scopes = self::scopesOf($model, $model);

        if ($scopes === []) {
            return [];
        }

        $trait = self::traitNameOf($class);
        $this->addNewFile(self::traitPathOf($file->path, $class), $this->traitCode($class, $trait, $scopes));

        if (self::usesTrait($resolver, $trait)) {
            return [];
        }

        $opening = strpos($file->code, '{', $resolver->getStartFilePos());
        $short = class_basename($trait);

        return [
            SourceEdit::inserting($opening + 1, "\n    use {$short};\n"),
            ...$this->importEdits($file, $trait),
        ];
    }

    private static function resolverIn(ParsedFile $file): Stmt\Class_|null
    {
        foreach (new NodeFinder()->findInstanceOf($file->statements, Stmt\Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';
            $isResolver = ! $class->isAbstract() && class_exists($name) && is_subclass_of($name, ModelResolver::class);

            if ($isResolver) {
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
    private static function scopesOf(string $class, string $model): array
    {
        $declaration = self::hasColumnsOf($class, $model) ? self::declarationOf($class) : null;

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

        foreach (self::ancestorsOf($declaration) as $ancestor) {
            foreach (self::scopesOf($ancestor, $model) as $method) {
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
    private static function hasColumnsOf(string $class, string $model): bool
    {
        $record = new $model();

        return match ($class) {
            HasCreatedScopes::class => $record->usesTimestamps() && $record->getCreatedAtColumn() !== null,
            HasUpdatedScopes::class => $record->usesTimestamps() && $record->getUpdatedAtColumn() !== null,
            default => true,
        };
    }

    private static function declarationOf(string $class): Stmt\ClassLike|null
    {
        $path = self::fileOf($class);

        if ($path === '') {
            return null;
        }

        foreach (new NodeFinder()->findInstanceOf(ParsedFile::fromPath($path)->statements, Stmt\ClassLike::class) as $node) {
            if ($node->namespacedName?->toString() === $class) {
                return $node;
            }
        }

        return null;
    }

    /**
     * The traits a class uses and the class it extends, leaving out the framework's own.
     *
     * @return list<string>
     */
    private static function ancestorsOf(Stmt\ClassLike $declaration): array
    {
        $names = [];

        foreach ($declaration->getTraitUses() as $use) {
            array_push($names, ...array_map(static fn (Node\Name $name) => $name->toString(), $use->traits));
        }

        if ($declaration instanceof Stmt\Class_ && $declaration->extends !== null) {
            $names[] = $declaration->extends->toString();
        }

        return array_values(array_filter($names, self::isProjectClass(...)));
    }

    private static function isProjectClass(string $class): bool
    {
        return str_starts_with($class, 'App\\') || str_starts_with($class, 'Domain\\');
    }

    private static function fileOf(string $class): string
    {
        $loader = require __DIR__.'/../../vendor/autoload.php';
        $file = $loader->findFile($class);

        if (is_string($file)) {
            return (string) realpath($file);
        }

        return '';
    }

    private static function isScope(Stmt\ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === Scope::class) {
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
                if ($name->toString() === $trait) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  list<Stmt\ClassMethod>  $scopes
     */
    private function traitCode(string $resolver, string $trait, array $scopes): string
    {
        $this->imports = [];
        $summary = '/**'."\n".' * The scopes of '.class_basename($resolver).' by name, written by tools/refactoring/resolver-scopes.php.'."\n".' *'."\n".' * @code-commandments-generated'."\n".' */';
        $builder = $this->factory->trait(class_basename($trait))->setDocComment(new Doc($summary));

        foreach ($scopes as $scope) {
            $builder->addStmt($this->constantOf($scope));
        }

        foreach ($scopes as $scope) {
            $builder->addStmt($this->methodOf($scope));
        }

        $namespace = $this->factory->namespace(Str::beforeLast($trait, '\\'));
        $imported = $this->imports;
        asort($imported);

        foreach ($imported as $class) {
            $namespace->addStmt($this->factory->use($class));
        }

        $strict = new Stmt\Declare_([new Node\DeclareItem('strict_types', new Node\Scalar\Int_(1))]);
        $code = new Standard()->prettyPrintFile([$strict, $namespace->addStmt($builder)->getNode()]);

        return $code."\n";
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
            $type instanceof Node\Name && ! $type->isSpecialClassName() => $this->nameFor($type->toString()),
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
}

exit(new ResolverScopeWriter()->run($_SERVER['argv'] ?? []));
