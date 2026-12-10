<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use App\Deprecated\Support\Resolver\Narrowing;
use App\Deprecated\Support\Resolver\ResolverNarrowings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;
use PhpParser\BuilderFactory;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use ReflectionIntersectionType;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionType;
use ReflectionUnionType;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Writes each model resolver's methods as @method lines in its docblock (doc 279), typed with the resolver's own
 * class and templates, which the editor keeps where it drops them through static: the reads by id (one, option,
 * collection), the chained reads (byId, byIds, locked, ignoringMissing) and every narrowing ResolverNarrowings finds
 * on its model. The resolver itself declares only modelClass(); ModelResolver answers the narrowings.
 *
 *   php tools/refactor resolver-methods [--apply]
 */
final class ResolverMethods extends RefactorTool
{
    /**
     * The first line of the generated block in a resolver's docblock.
     */
    private const string MARK = 'Written by php tools/refactor resolver-methods:';

    private BuilderFactory $factory;

    // ----------[ Steps ]----------

    public function __construct()
    {
        $this->factory = new BuilderFactory();
    }

    protected function steps(): array
    {
        return [
            $this->writeResolverMethods(...),
        ];
    }

    /**
     * Writes every model resolver's @method lines and modelClass(), and removes the traits that held its typed reads
     * and narrowings.
     */
    private function writeResolverMethods(CodebaseTree $tree): void
    {
        foreach ($tree->files('Resolver') as $file) {
            $resolver = $this->resolverIn($tree, $file);
            $model = $resolver === null ? null : self::modelOf($resolver);

            if ($resolver !== null && $model !== null) {
                $this->writeResolver($tree, $file, $resolver, $model);
            }
        }
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function writeResolver(CodebaseTree $tree, TreeFile $file, Stmt\Class_ $resolver, string $model): void
    {
        $this->removeTraits($tree, $file, $resolver);

        if ($resolver->getMethod('modelClass') === null) {
            array_unshift($resolver->stmts, $this->modelClassMethod($file, $model));
        }

        $this->addStaticReads($file, $resolver, $model);
        self::documentMissing($resolver, $model);

        $lines = $this->methodLines($file, $resolver, $model);
        $doc = self::docWith($resolver->getDocComment()?->getText() ?? '', $lines);

        if ($doc !== ($resolver->getDocComment()?->getText() ?? '')) {
            $resolver->setDocComment(new Doc($doc));
        }

        $file->markChanged();
    }

    /**
     * Takes the generated traits off the resolver and deletes their files: its typed reads and its narrowings.
     */
    private function removeTraits(CodebaseTree $tree, TreeFile $file, Stmt\Class_ $resolver): void
    {
        foreach ($resolver->stmts as $index => $statement) {
            if (! $statement instanceof Stmt\TraitUse) {
                continue;
            }

            $kept = array_values(array_filter($statement->traits, static fn (Node\Name $trait) => ! self::isGeneratedTrait($trait)));

            foreach (array_filter($statement->traits, self::isGeneratedTrait(...)) as $trait) {
                $tree->declaringFileOf(CodebaseTree::resolvedNameOf($trait))?->delete();
            }

            if ($kept === []) {
                unset($resolver->stmts[$index]);
            } else {
                $statement->traits = $kept;
            }
        }

        $resolver->stmts = array_values($resolver->stmts);
        $file->markChanged();
    }

    private static function isGeneratedTrait(Node\Name $trait): bool
    {
        $name = CodebaseTree::resolvedNameOf($trait);

        return str_ends_with($name, 'ResolverIdeSupport') || str_ends_with($name, 'ResolverScopes');
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function modelClassMethod(TreeFile $file, string $model): Stmt\ClassMethod
    {
        $short = $this->docName($file, $model);
        $fetch = new Expr\ClassConstFetch(new Node\Name($short), 'class');

        return $this->factory->method('modelClass')
            ->makePublic()
            ->makeStatic()
            ->setReturnType('string')
            ->setDocComment(new Doc("/**\n     * @return class-string<{$short}>\n     */"))
            ->addStmt(new Stmt\Return_($fetch))
            ->getNode();
    }

    /**
     * Gives the resolver's missing() its doc where it has none: the refusal of an id no record of its model has.
     *
     * @param  class-string<Model>  $model
     */
    private static function documentMissing(Stmt\Class_ $resolver, string $model): void
    {
        $missing = $resolver->getMethod('missing');

        if ($missing !== null && $missing->getDocComment() === null) {
            $short = class_basename($model);
            $missing->setDocComment(new Doc("/**\n     * The refusal of an id no {$short} has.\n     */"));
        }
    }

    /**
     * The reads by id as methods of the resolver, typed with its class and model, since the editor reads no nested
     * template in an @method line: one gives TaskResolver<Task>, option TaskResolver<Option<Task>> and collection
     * TaskResolver<Collection<int, Task>>. A read the resolver declares already is kept.
     *
     * @param  class-string<Model>  $model
     */
    private function addStaticReads(TreeFile $file, Stmt\Class_ $resolver, string $model): void
    {
        $resolverName = $resolver->name?->toString() ?? '';
        $modelName = $this->docName($file, $model);
        $reads = [
            'one' => [OneResolver::class, "{$resolverName}<{$modelName}>", 'The record of the id; a missing one is refused by name.'],
            'option' => [OptionResolver::class, "{$resolverName}<{$this->docName($file, Option::class)}<{$modelName}>>", 'The record of the id, or none.'],
            'collection' => [CollectionResolver::class, "{$resolverName}<{$this->docName($file, Collection::class)}<int, {$modelName}>>", 'Every record of the ids, in key order; a missing one is refused by name.'],
            'paginator' => [PaginatorResolver::class, "{$resolverName}<{$this->docName($file, LengthAwarePaginator::class)}<int, {$modelName}>>", 'One page of the records of the ids, the page the request asks for; a missing one is refused by name.'],
        ];
        $methods = [];

        foreach ($reads as $name => [$delegate, $type, $summary]) {
            if ($resolver->getMethod($name) === null) {
                $methods[] = $this->staticReadOf($file, $name, $delegate, $type, $summary);
            }
        }

        array_splice($resolver->stmts, self::afterReads($resolver), 0, $methods);
    }

    /**
     * The place after the resolver's modelClass() and the reads by id it already has, where new reads go.
     */
    private static function afterReads(Stmt\Class_ $resolver): int
    {
        $at = 0;

        foreach ($resolver->stmts as $index => $statement) {
            $isRead = $statement instanceof Stmt\ClassMethod
                && in_array($statement->name->toString(), ['modelClass', 'one', 'option', 'collection', 'paginator'], true);

            if ($isRead) {
                $at = $index + 1;
            }
        }

        return $at;
    }

    /**
     * @param  class-string  $delegate
     */
    private function staticReadOf(TreeFile $file, string $name, string $delegate, string $type, string $summary): Stmt\ClassMethod
    {
        $isMany = in_array($name, ['collection', 'paginator'], true);
        $parameter = new Node\Param(
            new Expr\Variable($isMany ? 'ids' : 'id'),
            null,
            new Node\Identifier($isMany ? 'string|array' : 'string'),
            variadic: $isMany,
        );
        $argument = new Node\Arg(new Expr\Variable($isMany ? 'ids' : 'id'), unpack: $isMany);
        $read = new Expr\StaticCall(new Node\Name($this->docName($file, $delegate)), 'byId', [$argument]);
        $delegated = new Expr\StaticCall(new Node\Name('self'), 'delegateTo', [new Node\Arg($read)]);
        $parameterDoc = $isMany ? "\n     * @param  string|string[]  \$ids" : '';

        return $this->factory->method($name)
            ->makePublic()
            ->makeStatic()
            ->addParam($parameter)
            ->setReturnType('self')
            ->setDocComment(new Doc("/**\n     * {$summary}\n     *{$parameterDoc}\n     * @return {$type}\n     */"))
            ->addStmt(new Stmt\Return_($delegated))
            ->getNode();
    }

    /**
     * The resolver's @method lines: its reads by id, its chained reads and its model's narrowings, leaving out every
     * name the resolver declares itself.
     *
     * @param  class-string<Model>  $model
     * @return list<string>
     */
    private function methodLines(TreeFile $file, Stmt\Class_ $resolver, string $model): array
    {
        $self = ($resolver->name?->toString() ?? '').self::templatesOf($resolver);
        $lock = $this->docName($file, ReadLock::class);
        $lines = [
            'byId' => "@method {$self} byId(string \$id)",
            'byIds' => "@method {$self} byIds(list<string> \$ids)",
            'locked' => "@method {$self} locked({$lock} \$mode = {$lock}::Update)",
            'ignoringMissing' => "@method {$self} ignoringMissing()",
        ];

        foreach (ResolverNarrowings::of($model) as $name => $narrowing) {
            $isModelResolverMethod = method_exists(ModelResolver::class, $name);
            $lines[$name] ??= $isModelResolverMethod ? null : "@method {$self} {$name}({$this->parametersOf($file, $narrowing)})";
        }

        $declared = array_map(static fn (Stmt\ClassMethod $method) => $method->name->toString(), $resolver->getMethods());

        return array_values(array_filter(array_diff_key($lines, array_flip($declared))));
    }

    /**
     * The narrowing's parameters as an @method line writes them: string $projectId, or the scope's own.
     */
    private function parametersOf(TreeFile $file, Narrowing $narrowing): string
    {
        if ($narrowing->isRelation) {
            return "string \${$narrowing->idName}";
        }

        $parameters = array_map(fn (ReflectionParameter $value) => $this->parameterOf($file, $value), $narrowing->values);

        return implode(', ', $parameters);
    }

    private function parameterOf(TreeFile $file, ReflectionParameter $value): string
    {
        $type = $this->documentedTypeOf($file, $value) ?? $this->typeOf($file, $value->getType());
        $variadic = $value->isVariadic() ? '...' : '';
        $default = $value->isDefaultValueAvailable() ? ' = '.var_export($value->getDefaultValue(), true) : '';

        return trim("{$type} {$variadic}\${$value->getName()}{$default}");
    }

    /**
     * The type the scope's @param line gives the value, such as list<string> rather than array, with each class it names
     * written as the resolver's file names it.
     */
    private function documentedTypeOf(TreeFile $file, ReflectionParameter $value): string|null
    {
        $scope = $value->getDeclaringFunction();
        $name = preg_quote($value->getName(), '/');
        preg_match('/@param\s+(.+?)\s+(?:\.\.\.)?\$'.$name.'\b/', $scope->getDocComment() ?: '', $match);

        if (! isset($match[1])) {
            return null;
        }

        $code = (string) file_get_contents((string) $scope->getFileName());
        $named = fn (array $class) => $this->docName($file, self::resolvedClassIn($code, $class[0]));

        return preg_replace_callback('/(?<![\w\\\\])\\\\?[A-Z][\w\\\\]*/', $named, $match[1]);
    }

    /**
     * The whole name of a class as the code names it: through its imports, or in its namespace, or global.
     */
    private static function resolvedClassIn(string $code, string $name): string
    {
        if (str_starts_with($name, '\\')) {
            return ltrim($name, '\\');
        }

        $first = strtolower(explode('\\', $name)[0]);
        $rest = strstr($name, '\\') ?: '';
        preg_match_all('/^use\s+([\w\\\\]+)(?:\s+as\s+(\w+))?;/m', $code, $imports, PREG_SET_ORDER);

        foreach ($imports as $import) {
            $given = $import[2] ?? '';
            $alias = strtolower($given === '' ? class_basename($import[1]) : $given);

            if ($alias === $first) {
                return $import[1].$rest;
            }
        }

        preg_match('/^namespace\s+([\w\\\\]+);/m', $code, $namespace);
        $local = ($namespace[1] ?? '').'\\'.$name;

        return class_exists($local) || interface_exists($local) ? $local : $name;
    }

    private function typeOf(TreeFile $file, ReflectionType|null $type): string
    {
        return match (true) {
            $type instanceof ReflectionUnionType => implode('|', array_map(fn (ReflectionType $each) => $this->typeOf($file, $each), $type->getTypes())),
            $type instanceof ReflectionIntersectionType => implode('&', array_map(fn (ReflectionType $each) => $this->typeOf($file, $each), $type->getTypes())),
            $type instanceof ReflectionNamedType && ! $type->isBuiltin() => ($type->allowsNull() ? '?' : '').$this->docName($file, $type->getName()),
            $type instanceof ReflectionNamedType => ($type->allowsNull() && $type->getName() !== 'mixed' && $type->getName() !== 'null' ? '?' : '').$type->getName(),
            default => '',
        };
    }

    /**
     * The name a doc in the file gives a class: its short name, imported, or the whole name where the short one is
     * taken by another class.
     */
    private function docName(TreeFile $file, string $class): string
    {
        $short = class_basename($class);
        $taken = $file->imports()[strtolower($short)] ?? null;

        if ($taken === null && strtolower($short) !== strtolower(self::namespaceClassShortName($file, $class))) {
            $file->import($class);

            return $short;
        }

        return $taken === null || $taken === $class ? $short : '\\'.$class;
    }

    /**
     * The short name the class would have when it stands in the file's own namespace, which needs no import.
     */
    private static function namespaceClassShortName(TreeFile $file, string $class): string
    {
        $namespace = $file->namespaceNode()?->name?->toString() ?? '';

        return str_starts_with($class, $namespace.'\\') && ! str_contains(substr($class, strlen($namespace) + 1), '\\')
            ? class_basename($class)
            : '';
    }

    /**
     * The docblock with its generated block replaced by these lines, after a blank line, its own lines kept.
     *
     * @param  list<string>  $lines
     */
    private static function docWith(string $doc, array $lines): string
    {
        $body = $doc === '' ? [] : explode("\n", trim(substr(trim($doc), 3, -2)));
        $own = [];

        foreach ($body as $line) {
            $text = ltrim(ltrim(trim($line), '*'));

            if (str_starts_with($text, '@method') || $text === self::MARK) {
                continue;
            }

            $own[] = rtrim(' * '.$text);
        }

        while ($own !== [] && end($own) === ' *') {
            array_pop($own);
        }

        $generated = [' * '.self::MARK, ' *', ...array_map(static fn (string $line) => ' * '.$line, $lines)];
        $all = $own === [] ? $generated : [...$own, ' *', ...$generated];

        return "/**\n".implode("\n", $all)."\n */";
    }

    private function resolverIn(CodebaseTree $tree, TreeFile $file): Stmt\Class_|null
    {
        foreach ($file->nodesOf(Stmt\Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';
            $isResolver = ! $class->isAbstract() && class_exists($name) && is_subclass_of($name, ModelResolver::class);

            if ($isResolver) {
                return $class;
            }
        }

        return null;
    }

    /**
     * The model the resolver reads, as its modelClass() answers.
     *
     * @return class-string<Model>|null
     */
    private static function modelOf(Stmt\Class_ $resolver): string|null
    {
        $name = $resolver->namespacedName?->toString() ?? '';
        $method = new ReflectionMethod($name, 'modelClass');

        return $method->isAbstract() ? null : $name::modelClass();
    }

    /**
     * The resolver's templates, as its methods name what they return: <T> in TaskResolver<T>.
     */
    private static function templatesOf(Stmt\Class_ $resolver): string
    {
        $doc = $resolver->getDocComment()?->getText() ?? '';
        preg_match_all('/@template(?:-covariant)?\s+(\w+)/', $doc, $matches);

        return $matches[1] === [] ? '' : '<'.implode(', ', $matches[1]).'>';
    }

    // ----------[ Tests ]----------

    /**
     * The resolver-methods tool on a resolver whose model has one scope; nothing is written.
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
                        'a resolver gets an @method line for each read and for the scope its model marks',
                        new ResolverMethods(),
                        [
                            'tests/Deprecated/Fixtures/RefactorTools/ResolverMethods/Memo.php',
                            'tests/Deprecated/Fixtures/RefactorTools/ResolverMethods/MemoResolver.php',
                        ],
                    ),
                ];
            }
        };
    }
}
