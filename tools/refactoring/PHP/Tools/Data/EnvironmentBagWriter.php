<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use App\Engine\Docker\Dto\EnvironmentVariableBag;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\Coalesce;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Data\EnvironmentArrayValidator;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\DocumentationComment;
use Tools\Refactoring\PHP\Support\MethodCallIndex;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeMethod;
use Tools\Refactoring\PHP\Support\TreeNodeIndex;
use Tools\Refactoring\PHP\Support\TreeValueTypeReader;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Makes every container environment an EnvironmentVariableBag: a parameter or property named environment typed array
 * takes the bag, an array of names and values handed to one, set as $environment or written into it becomes the bag's
 * with() calls, and a read of one variable becomes valueOf(). The engine's test doubles and the tests' own process
 * environments are left alone; an array it cannot rewrite, such as one that spreads another, is listed for a hand fix.
 */
final class EnvironmentBagWriter extends RefactorTool
{
    /**
     * The short name of the bag.
     */
    private const string BAG = 'EnvironmentVariableBag';

    /**
     * The nodes the call index reads.
     */
    private const array INDEXED_NODES = [
        ClassLike::class,
        ...MethodCallIndex::CALL_SITES,
    ];

    /**
     * Each method with an environment bag parameter, retyped or typed so already, with the place of that parameter.
     *
     * @var list<array{method: TreeMethod, position: int}>
     */
    private array $retyped = [];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->retypeDeclarations(...),
            $this->rewriteArrays(...),
            $this->rewriteReads(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Gives every parameter and property named environment typed array the bag's type, its doc line and its default.
     */
    private function retypeDeclarations(CodebaseTree $tree): void
    {
        foreach ($tree->files(EnvironmentArrayValidator::ENVIRONMENT) as $file) {
            if (self::holdsProcessEnvironments($file)) {
                continue;
            }

            foreach ($file->nodesOf(ClassLike::class) as $class) {
                $this->retypeClass($file, $class);
            }
        }
    }

    /**
     * Rewrites each array of names and values handed to a retyped parameter, set as $environment or written into it.
     */
    private function rewriteArrays(CodebaseTree $tree): void
    {
        $methods = array_column($this->retyped, 'method');
        $nodes = TreeNodeIndex::of($tree, self::INDEXED_NODES);
        $calls = MethodCallIndex::of($tree, $methods, $nodes);

        foreach ($this->retyped as $entry) {
            foreach ($calls->callsOf($entry['method']->target()) as [$file, $call]) {
                $this->rewriteArgument($file, $call->args, $entry['position']);
            }
        }

        foreach ($tree->files(EnvironmentArrayValidator::ENVIRONMENT) as $file) {
            if (self::holdsProcessEnvironments($file)) {
                continue;
            }

            foreach ($file->nodesOf(Assign::class) as $assign) {
                $this->rewriteAssignment($file, $assign);
            }
        }
    }

    /**
     * Rewrites each read of one variable of a bag, $start->environment['MODE'], into the bag's valueOf().
     */
    private function rewriteReads(CodebaseTree $tree): void
    {
        $values = new TreeValueTypeReader($tree, new TypeFamilyIndex($tree));
        $holders = self::bagHoldersIn($tree);

        foreach ($tree->files('->environment[') as $file) {
            foreach ($file->nodesOf(ArrayDimFetch::class) as $read) {
                $this->rewriteRead($file, $values, $holders, $read);
            }
        }
    }

    /**
     * Retypes the environment parameters of the class's methods and its environment properties.
     */
    private function retypeClass(TreeFile $file, ClassLike $class): void
    {
        $className = $class->namespacedName?->toString() ?? '';

        foreach ($class->getMethods() as $method) {
            foreach (array_values($method->params) as $position => $parameter) {
                $isRetyped = EnvironmentArrayValidator::isEnvironmentArray($parameter) && ! EnvironmentArrayValidator::isEntryList($method);

                if ($isRetyped) {
                    $this->retypeParameter($file, $method, $parameter);
                }

                if ($isRetyped || self::isEnvironmentBag($parameter)) {
                    $this->retyped[] = [
                        'method' => new TreeMethod($file, $class, $className, $method),
                        'position' => $position,
                    ];
                }
            }
        }

        foreach ($class->getProperties() as $property) {
            if (self::isEnvironmentArrayProperty($property)) {
                $property->type = new Name(self::BAG);

                $file->import(EnvironmentVariableBag::class);

                $file->markChanged();
            }
        }
    }

    /**
     * Gives the parameter the bag's type, an empty bag for an empty default, and the bag in its @param line.
     */
    private function retypeParameter(TreeFile $file, ClassMethod $method, Param $parameter): void
    {
        $parameter->type = new Name(self::BAG);

        if ($parameter->default instanceof Array_ && $parameter->default->items === []) {
            $parameter->default = new New_(new Name(self::BAG));
        }

        $comment = $method->getDocComment();

        if ($comment !== null) {
            $types = DocumentationComment::parameterTypesOf($comment->getText());

            if (isset($types[EnvironmentArrayValidator::ENVIRONMENT])) {
                $types[EnvironmentArrayValidator::ENVIRONMENT] = self::BAG;

                $method->setDocComment(new Doc(DocumentationComment::withParameters($comment->getText(), $types)));
            }
        }

        $file->import(EnvironmentVariableBag::class);

        $file->markChanged();
    }

    /**
     * Rewrites the argument that fills the environment parameter at the place, when it is an array of names and values.
     *
     * @param  TreeFile  $file
     * @param  array<Node>  $arguments
     * @param  int  $position
     * @return void
     */
    private function rewriteArgument(TreeFile $file, array $arguments, int $position): void
    {
        foreach (array_values($arguments) as $index => $argument) {
            if (! $argument instanceof Arg || $argument->unpack) {
                return;
            }

            $isNamed = $argument->name?->toString() === EnvironmentArrayValidator::ENVIRONMENT;
            $isAtPlace = $argument->name === null && $index === $position;

            if ($isNamed || $isAtPlace) {
                $this->rewriteValue($file, $argument, 'value');

                return;
            }
        }
    }

    /**
     * Rewrites $environment = [...] into the bag, and $environment['NAME'] = $value into a with() of it.
     */
    private function rewriteAssignment(TreeFile $file, Assign $assign): void
    {
        if (EnvironmentArrayValidator::isEnvironmentVariable($assign->var)) {
            $this->rewriteValue($file, $assign, 'expr');

            return;
        }

        $target = $assign->var;

        if ($target instanceof ArrayDimFetch && EnvironmentArrayValidator::isEnvironmentVariable(
            $target->var,
        ) && self::isName($target->dim)) {
            $environment = new Variable(EnvironmentArrayValidator::ENVIRONMENT);
            $with = new MethodCall($environment, 'with', [new Arg($target->dim), new Arg($assign->expr)]);

            $assign->var = new Variable(EnvironmentArrayValidator::ENVIRONMENT);
            $assign->expr = $with;

            $file->markChanged();
        }
    }

    /**
     * Replaces the array the node holds under the property with the bag of its names and values, or lists it when its
     * keys are not all names.
     */
    private function rewriteValue(TreeFile $file, Node $holder, string $property): void
    {
        $value = $holder->{$property};

        if (! $value instanceof Array_) {
            return;
        }

        if (! self::isNamedValues($value)) {
            fwrite(
                STDERR,
                "{$file->path}:{$value->getStartLine()}\tthe environment is not names and values: fix by hand\n",
            );

            return;
        }

        $holder->{$property} = self::bagOf($value);

        $file->import(EnvironmentVariableBag::class);

        $file->markChanged();
    }

    /**
     * Rewrites the read when it reads one variable of a class's environment bag.
     *
     * @param  TreeFile  $file
     * @param  TreeValueTypeReader  $values
     * @param  array<string, true>  $holders
     * @param  ArrayDimFetch  $read
     * @return void
     */
    private function rewriteRead(TreeFile $file, TreeValueTypeReader $values, array $holders, ArrayDimFetch $read): void
    {
        $fetch = $read->var;

        if (! $fetch instanceof PropertyFetch || ! self::isNamed($fetch->name) || ! self::isName($read->dim)) {
            return;
        }

        $type = $values->typeOf($fetch->var);

        if ($type === null || ! isset($holders[ltrim($type, '\\')])) {
            fwrite(
                STDERR,
                "{$file->path}:{$read->getStartLine()}\tthe environment's class is not known: fix by hand\n",
            );

            return;
        }

        $value = new MethodCall($fetch, 'valueOf', [new Arg($read->dim)]);
        $parent = $read->getAttribute('parent');

        if ($parent instanceof Coalesce && $parent->left === $read) {
            $file->replace($parent, new MethodCall($value, 'getOrElse', [new Arg($parent->right)]));

            return;
        }

        $file->replace($read, new MethodCall($value, 'get'));
    }

    /**
     * Every class whose property named environment is a bag, by its full name.
     *
     * @param  CodebaseTree  $tree
     * @return array<string, true>
     */
    private static function bagHoldersIn(CodebaseTree $tree): array
    {
        $holders = [];

        foreach ($tree->files(self::BAG) as $file) {
            foreach ($file->nodesOf(ClassLike::class) as $class) {
                if (self::holdsBag($class)) {
                    $holders[$class->namespacedName?->toString() ?? ''] = true;
                }
            }
        }

        return $holders;
    }

    /**
     * Whether the class has a property or a promoted parameter named environment typed as the bag.
     */
    private static function holdsBag(ClassLike $class): bool
    {
        foreach ($class->getProperties() as $property) {
            if (self::isNamed($property->props[0]->name) && self::isBagType($property->type)) {
                return true;
            }
        }

        $constructor = $class->getMethod('__construct');

        foreach ($constructor->params ?? [] as $parameter) {
            if ($parameter->isPromoted() && EnvironmentArrayValidator::isEnvironmentVariable($parameter->var) && self::isBagType(
                $parameter->type,
            )) {
                return true;
            }
        }

        return false;
    }

    /**
     * The bag of the array's names and values: new EnvironmentVariableBag()->with('NAME', $value)->...
     */
    private static function bagOf(Array_ $array): Expr
    {
        $bag = new New_(new Name(self::BAG));

        foreach ($array->items as $item) {
            $bag = new MethodCall($bag, 'with', [new Arg($item->key), new Arg($item->value)]);
        }

        return $bag;
    }

    /**
     * Whether every item of the array is a value under a name, with no spread.
     */
    private static function isNamedValues(Array_ $array): bool
    {
        foreach ($array->items as $item) {
            if ($item->unpack || ! self::isName($item->key)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the key is a written name: a text or a class constant.
     */
    private static function isName(Node|null $key = null): bool
    {
        return $key instanceof String_ || $key instanceof ClassConstFetch;
    }

    /**
     * Whether the parameter is named environment and already typed as the bag.
     */
    private static function isEnvironmentBag(Param $parameter): bool
    {
        return EnvironmentArrayValidator::isEnvironmentVariable($parameter->var) && self::isBagType($parameter->type);
    }

    /**
     * Whether the property is named environment and typed array.
     */
    private static function isEnvironmentArrayProperty(Property $property): bool
    {
        return self::isNamed($property->props[0]->name) && EnvironmentArrayValidator::isArrayType($property->type);
    }

    /**
     * Whether the identifier is environment.
     */
    private static function isNamed(Node|string $name): bool
    {
        return $name instanceof Identifier && $name->toString() === EnvironmentArrayValidator::ENVIRONMENT;
    }

    /**
     * Whether the file holds process environments, which stay arrays.
     */
    private static function holdsProcessEnvironments(TreeFile $file): bool
    {
        $parts = $file->namespaceNode()?->name?->getParts() ?? [];

        return EnvironmentArrayValidator::holdsProcessEnvironments($parts);
    }

    /**
     * Whether the type names the bag.
     */
    private static function isBagType(Node|null $type = null): bool
    {
        return $type instanceof Name && $type->getLast() === self::BAG;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say.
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
                        'an array environment becomes the bag: its parameters, the arrays handed to them, set and written, and the reads of one variable',
                        new EnvironmentBagWriter(),
                        [
                            'tests/Fixtures/RefactorTools/EnvironmentBags/Domain/Boats/Support/BoatRunner.php',
                            'tests/Fixtures/RefactorTools/EnvironmentBags/Domain/Boats/Support/BoatStart.php',
                            'tests/Fixtures/RefactorTools/EnvironmentBags/Domain/Boats/Support/HarbourLauncher.php',
                        ],
                    ),
                ];
            }
        };
    }
}
