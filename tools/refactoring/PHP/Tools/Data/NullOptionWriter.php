<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use App\Engine\Options\Option;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Attribute;
use PhpParser\Node\ClosureUse;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\UnionType;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Data\NullableTypeValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\ConstructorUseIndex;
use Tools\Refactoring\PHP\Support\DocumentationComment;
use Tools\Refactoring\PHP\Support\Exceptions\BlankDefaultLeft;
use Tools\Refactoring\PHP\Support\Exceptions\ValueFlowStopped;
use Tools\Refactoring\PHP\Support\FileReplacement;
use Tools\Refactoring\PHP\Support\FlowParameter;
use Tools\Refactoring\PHP\Support\FollowedMethodValidator;
use Tools\Refactoring\PHP\Support\MethodCallIndex;
use Tools\Refactoring\PHP\Support\NodeReplacement;
use Tools\Refactoring\PHP\Support\NodeReplacer;
use Tools\Refactoring\PHP\Support\NullReadPlanner;
use Tools\Refactoring\PHP\Support\NullValueBuilder;
use Tools\Refactoring\PHP\Support\OptionNodeBuilder;
use Tools\Refactoring\PHP\Support\ParameterTagLine;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeMethod;
use Tools\Refactoring\PHP\Support\TreeNodeIndex;
use Tools\Refactoring\PHP\Support\TreeVariable;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;
use Tools\Refactoring\PHP\Support\ValueFlowTracer;
use Tools\Refactoring\PHP\Support\VariableReadFinder;

/**
 * Makes each value NullableTypeValidator finds an Option, where every place that fills and reads it can be followed: a
 * parameter, a promoted property or the result of a method. The places that fill it give an Option, a comparison with
 * null asks the Option, a fallback goes into it, and a read behind such a comparison takes the value out. A local that
 * is only read in those ways keeps the Option too. What it leaves is printed as "by hand: <file>:<line>: <reason>", and
 * a read that may be of such a property as "check: <file>:<line>". It reads the calls of the whole tree, so run it without --in. Takes no arguments.
 */
final class NullOptionWriter extends RefactorTool
{
    /**
     * The kinds of node the tool and the parts it uses read, walked once per run.
     */
    private const array INDEXED_NODES = [
        ClassLike::class,
        Arg::class,
        Attribute::class,
        FuncCall::class,
        PropertyFetch::class,
        NullsafePropertyFetch::class,
        ...MethodCallIndex::CALL_SITES,
    ];

    /**
     * The types a nullable type may join that one Option does not stand for.
     */
    private const array JOINED_TYPES = [
        'Option',
        'Optional',
    ];

    /**
     * The places that fill the parameters of each constructor.
     */
    private ConstructorUseIndex $constructors;

    /**
     * What each type of the project stands below.
     */
    private TypeFamilyIndex $types;

    /**
     * Every method of the app and the domains with a value that may be null, the ones that fill in a signature too.
     *
     * @var list<TreeMethod>
     */
    private array $methods = [];

    /**
     * Whether a method can be followed to every call.
     */
    private FollowedMethodValidator $validator;

    /**
     * The calls of a method and the reads of a property outside its class.
     */
    private ValueFlowTracer $flow;

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeOptions(...),
            $this->writeOptionLocals(...),
            $this->writeFilledProperties(...),
            $this->writePlainArguments(...),
        ];
    }

    /**
     * Makes every parameter and result the rule finds an Option, or prints why it is left.
     */
    private function writeOptions(CodebaseTree $tree): void
    {
        $nodes = TreeNodeIndex::of($tree, self::INDEXED_NODES);
        $methods = self::judgedMethodsIn($nodes, $tree->root());
        $types = new TypeFamilyIndex($tree);
        $calls = MethodCallIndex::of($tree, $methods, $nodes);

        $this->constructors = new ConstructorUseIndex($tree, $nodes);
        $this->validator = new FollowedMethodValidator($tree, $types, $calls);
        $this->flow = new ValueFlowTracer($tree, $types, $calls, $nodes, $methods, static fn (): bool => true, static fn (): bool => true, static fn (): bool => true);

        $this->types = $types;

        $this->methods = $methods;

        foreach ($methods as $method) {
            foreach (NullableTypeValidator::declarationsIn([$method->method]) as $declaration) {
                $this->writeDeclaration($method, $declaration);
            }
        }
    }

    /**
     * Every method of a named class in app and the domains that has a value that may be null.
     *
     * @param  TreeNodeIndex  $nodes
     * @param  string  $root  the folder of the project
     * @return list<TreeMethod>
     */
    private static function judgedMethodsIn(TreeNodeIndex $nodes, string $root): array
    {
        $methods = [];

        foreach ($nodes->nodesOf(ClassLike::class) as [$file, $class]) {
            $className = $class->namespacedName?->toString();

            foreach (self::isJudged($file, $class, $root) ? $class->getMethods() : [] as $method) {
                if (NullableTypeValidator::declarationsIn([$method], takesOverrides: true) !== []) {
                    $methods[] = new TreeMethod($file, $class, $className, $method);
                }
            }
        }

        return $methods;
    }

    /**
     * Whether the class is a named one the rule judges that no generator writes.
     */
    private static function isJudged(TreeFile $file, ClassLike $class, string $root): bool
    {
        $isGenerated = FollowedMethodValidator::hasAttribute($class->attrGroups, 'Generated');

        return $class->namespacedName !== null && ! $isGenerated && NullableTypeValidator::isJudged($file->path, $root);
    }

    /**
     * Makes the parameter or the result of the method an Option, or prints why it is left.
     */
    private function writeDeclaration(TreeMethod $method, Node $declaration): void
    {
        $line = $declaration->getStartLine();

        try {
            if ($declaration instanceof Param && in_array($declaration, $method->method->params, true)) {
                $this->writeParameter($method, $declaration);
            } elseif ($declaration === $method->method) {
                $this->writeResult($method);
            } else {
                throw BlankDefaultLeft::because('a closure');
            }
        } catch (BlankDefaultLeft|ValueFlowStopped $left) {
            echo "by hand: {$method->file->path}:{$line}: {$left->getMessage()}", PHP_EOL;
        }
    }

    /**
     * Makes the parameter an Option with its doc line, its arguments and its reads.
     *
     * @param  TreeMethod  $method
     * @param  Param  $parameter
     *
     * @throws BlankDefaultLeft
     */
    private function writeParameter(TreeMethod $method, Param $parameter): void
    {
        self::assertPlain($parameter->type);

        $position = (int) array_search($parameter, $method->method->params, true);
        $flow = new FlowParameter($method->file, $method->class, $method->className, $method->method, $parameter, $position);

        $reads = $this->readReplacementsOf($flow);
        $givenValues = $this->givenValuesOf($flow);

        $comment = $method->method->getDocComment();

        $documented = $comment !== null && ParameterTagLine::hasLine($method->method, $flow->name())
            ? DocumentationComment::withOptionParameter($comment->getText(), $flow->name())
            : ParameterTagLine::typed($method->method, $flow->name(), self::optionTypeOf($parameter->type));

        $method->method->setDocComment(new Doc($documented));

        $parameter->type = OptionNodeBuilder::optionType();
        $parameter->default = $parameter->default === null ? null : NullValueBuilder::optionOf($parameter->default);

        NodeReplacer::linkChildren($parameter);

        $method->file->importAll(OptionNodeBuilder::classesIn($parameter));

        $method->file->markChanged();

        self::writeReads($reads);

        self::writeGivenValues($givenValues);
    }

    /**
     * Makes the result of the method an Option with its doc line, its returns and the reads of its calls; for a method
     * of an interface in every class that implements it too.
     *
     * @param  TreeMethod  $method
     *
     * @throws BlankDefaultLeft
     */
    private function writeResult(TreeMethod $method): void
    {
        self::assertPlain($method->method->returnType);

        $family = [
            $method,
            ...$this->implementationsOf($method),
        ];

        $givenValues = [];
        $reads = [];

        foreach ($family as $member) {
            $this->assertFollowed($member);

            $givenValues = [
                ...$givenValues,
                ...self::returnsOf($member),
            ];

            $reads = [
                ...$reads,
                ...$this->readsOfResult($member),
            ];
        }

        foreach ($family as $member) {
            self::writeResultType($member);
        }

        self::writeReads($reads);

        self::writeGivenValues($givenValues);
    }

    /**
     * The methods of the project's classes that fill in the method of an interface; none for any other method.
     *
     * @param  TreeMethod  $method
     * @return list<TreeMethod>
     */
    private function implementationsOf(TreeMethod $method): array
    {
        if (! $method->class instanceof Interface_) {
            return [];
        }

        $isBelow = fn (TreeMethod $other): bool => $other->method->name->toString() === $method->method->name->toString()
            && $this->types->isBelow($other->className, $method->className);

        return array_values(array_filter($this->methods, $isBelow));
    }

    /**
     * Refuses a method with a call the tool cannot follow.
     *
     * @param  TreeMethod  $method
     *
     * @throws BlankDefaultLeft
     */
    private function assertFollowed(TreeMethod $method): void
    {
        if ($method->class instanceof Interface_) {
            return;
        }

        $this->validator->assertDeclaredBody($method);

        if (! $this->isImplementation($method)) {
            $this->validator->assertFollowed($method);
        }
    }

    /**
     * Whether the method fills in a signature another type gives.
     */
    private function isImplementation(TreeMethod $method): bool
    {
        return FollowedMethodValidator::hasAttribute($method->method->attrGroups, class_basename(Override::class));
    }

    /**
     * Every return of the method itself, with its file.
     *
     * @param  TreeMethod  $method
     * @return list<array{TreeFile, Return_}>
     */
    private static function returnsOf(TreeMethod $method): array
    {
        $returns = TreeFile::findInstancesIn(
            $method->method,
            Return_::class,
            static fn (Return_ $return): bool => TreeMethod::functionOf($return) === $method->method,
        );

        return array_map(static fn (Return_ $return): array => [
            $method->file,
            $return,
        ], $returns);
    }

    /**
     * What each call of the method becomes.
     *
     * @param  TreeMethod  $method
     * @return list<FileReplacement>
     *
     * @throws BlankDefaultLeft when the method is handed on as a callable
     */
    private function readsOfResult(TreeMethod $method): array
    {
        $reads = [];

        foreach ($this->flow->callsOf($method) as [$file, $call]) {
            if ($call->isFirstClassCallable()) {
                throw BlankDefaultLeft::because("handed on as a callable at {$file->path}:{$call->getStartLine()}");
            }

            $reads[] = new FileReplacement($file, NullReadPlanner::replacementOf($call));
        }

        return $reads;
    }

    /**
     * Makes the method declare it returns an Option, with its doc line.
     */
    private static function writeResultType(TreeMethod $method): void
    {
        $comment = $method->method->getDocComment();

        $documented = $comment !== null && DocumentationComment::returnTypeOf($comment->getText()) !== null
            ? DocumentationComment::withOptionReturn($comment->getText())
            : ParameterTagLine::returnTyped($method->method, self::optionTypeOf($method->method->returnType));

        if (! str_contains($documented, '@inheritDoc')) {
            $method->method->setDocComment(new Doc($documented));
        }

        $method->method->returnType = OptionNodeBuilder::optionType();

        $method->method->returnType->setAttribute('parent', $method->method);

        $method->file->import(Option::class);

        $method->file->markChanged();
    }

    /**
     * What each read of the parameter becomes: in its method, and for a promoted property in its class and on other
     * objects.
     *
     * @param  FlowParameter  $parameter
     * @return list<FileReplacement>
     *
     * @throws BlankDefaultLeft when the value is written again
     */
    private function readReplacementsOf(FlowParameter $parameter): array
    {
        $variable = new TreeVariable($parameter->class, $parameter->method, $parameter->parameter);
        $reads = new VariableReadFinder($variable)->reads();

        $found = array_map(static fn (Expr $read): array => [
            $parameter->file,
            $read,
        ], $reads);

        if ($parameter->isPromoted()) {
            $found = [
                ...$found,
                ...$this->flow->typedReadsOf($parameter),
            ];

            $this->listUntypedReads($parameter);
        }

        $replacements = [];

        foreach ($found as [$file, $read]) {
            $parent = $read->getAttribute('parent');

            if ($parent instanceof ClosureUse) {
                continue;
            }

            if (VariableReadFinder::isWritten($read, $parent)) {
                throw BlankDefaultLeft::because("written at {$file->path}:{$read->getStartLine()}");
            }

            $replacements[] = new FileReplacement($file, NullReadPlanner::replacementOf($read));
        }

        return $replacements;
    }

    /**
     * Prints each read of the property's name on an object the tree cannot type, as it may be one of this class.
     */
    private function listUntypedReads(FlowParameter $parameter): void
    {
        foreach ($this->flow->untypedReadsOf($parameter) as [$file, $read]) {
            echo "check: {$file->path}:{$read->getStartLine()}: may read {$parameter->className}::\${$parameter->name()}", PHP_EOL;
        }
    }

    /**
     * Every place that gives the parameter its value: an argument of a call, and an item a clone of $this is given.
     *
     * @param  FlowParameter  $parameter
     * @return list<array{TreeFile, Arg|ArrayItem}>
     *
     * @throws BlankDefaultLeft when a call cannot be followed
     */
    private function givenValuesOf(FlowParameter $parameter): array
    {
        if (! $parameter->isConstructor()) {
            $this->validator->assertDeclaredBody($parameter);

            $this->validator->assertFollowed($parameter);

            return self::argumentsIn($this->flow->callsOf($parameter), $parameter);
        }

        return [
            ...self::argumentsIn($this->constructors->callsOf($parameter->className), $parameter),
            ...$this->constructors->cloneItemsOf($parameter->className, $parameter->name()),
        ];
    }

    /**
     * The argument each call gives the parameter.
     *
     * @param  list<array{TreeFile, New_|Attribute|StaticCall|MethodCall}>  $calls
     * @param  FlowParameter  $parameter
     * @return list<array{TreeFile, Arg}>
     *
     * @throws BlankDefaultLeft when a call has an argument that cannot be placed
     */
    private static function argumentsIn(array $calls, FlowParameter $parameter): array
    {
        $found = [];

        foreach ($calls as [$file, $call]) {
            $arguments = array_values($call->args);
            $argument = ValueFlowTracer::argumentFor($arguments, $parameter->parameter, $parameter->position);

            $isOpen = array_any($arguments, static fn (Node $given): bool => ! $given instanceof Arg || $given->unpack);

            if ($isOpen) {
                throw BlankDefaultLeft::because("called with arguments the tool cannot place at {$file->path}:{$call->getStartLine()}");
            }

            if ($argument !== null) {
                $found[] = [
                    $file,
                    $argument,
                ];
            }
        }

        return $found;
    }

    /**
     * Puts what each read becomes in its place.
     *
     * @param  list<FileReplacement>  $reads
     */
    private static function writeReads(array $reads): void
    {
        foreach ($reads as $read) {
            self::replace($read->file, $read->replacement->old, $read->replacement->new);
        }
    }

    /**
     * Gives every place an Option of the value it has.
     *
     * @param  list<array{TreeFile, Arg|ArrayItem|Return_}>  $givenValues
     */
    private static function writeGivenValues(array $givenValues): void
    {
        foreach ($givenValues as [$file, $holder]) {
            $value = $holder instanceof Return_ ? $holder->expr : $holder->value;

            if ($value !== null) {
                self::replace($file, $value, NullValueBuilder::optionOf($value));
            }
        }
    }

    /**
     * Makes every local that takes the value of an Option or null keep the Option, where each of its reads asks the
     * Option or takes the value behind such a question.
     */
    private function writeOptionLocals(CodebaseTree $tree): void
    {
        foreach ($tree->nodesOf(Assign::class, 'getOrElse') as [$file, $assignment]) {
            if (! NullReadPlanner::isOrNull($assignment->expr) || ! TreeVariable::isLocalStatement($assignment)) {
                continue;
            }

            try {
                $variable = TreeVariable::ofLocal($assignment);
            } catch (BlankDefaultLeft) {
                continue;
            }

            $reads = new VariableReadFinder($variable)->reads();

            if (array_any($reads, self::isKeptRead(...))) {
                continue;
            }

            $replacements = array_map(NullReadPlanner::replacementOf(...), $reads);

            if (array_any($replacements, static fn (NodeReplacement $replacement): bool => NullReadPlanner::isOrNull($replacement->new))) {
                continue;
            }

            foreach ($replacements as $replacement) {
                self::replace($file, $replacement->old, $replacement->new);
            }

            self::replace($file, $assignment->expr, NullValueBuilder::optionOf($assignment->expr));
        }
    }

    /**
     * Whether the read writes the local or takes it along into a closure, so the local stays as it is.
     */
    private static function isKeptRead(Expr $read): bool
    {
        $parent = $read->getAttribute('parent');

        return $parent instanceof ClosureUse || VariableReadFinder::isWritten($read, $parent);
    }

    /**
     * Hands an Option on as it is wherever its value or null is given to from() for a property that is an Option.
     */
    private function writeFilledProperties(CodebaseTree $tree): void
    {
        $uses = new ConstructorUseIndex($tree, TreeNodeIndex::of($tree, self::INDEXED_NODES));

        foreach ($uses->filledParameters() as [$parameter, $items]) {
            if (! $parameter->type instanceof Name || $parameter->type->getLast() !== class_basename(Option::class)) {
                continue;
            }

            foreach ($items as [$file, $item]) {
                if (NullReadPlanner::isOrNull($item->value)) {
                    self::replace($file, $item->value, NullValueBuilder::optionOf($item->value));
                }
            }
        }
    }

    /**
     * Hands the plain value on wherever a new Some() of it fills a parameter that takes the value as well as an Option.
     */
    private function writePlainArguments(CodebaseTree $tree): void
    {
        $nodes = TreeNodeIndex::of($tree, self::INDEXED_NODES);
        $methods = self::methodsTakingEither($nodes);
        $calls = MethodCallIndex::of($tree, $methods, $nodes);
        $constructors = new ConstructorUseIndex($tree, $nodes);

        foreach ($methods as $method) {
            $sites = $method->isConstructor() ? $constructors->callsOf($method->className) : $calls->callsOf($method->target());

            foreach ($method->method->params as $position => $parameter) {
                if (! self::takesEither($parameter)) {
                    continue;
                }

                foreach ($sites as [$file, $site]) {
                    $value = ValueFlowTracer::argumentFor(array_values($site->args), $parameter, $position)?->value;

                    if ($value instanceof New_ && OptionNodeBuilder::isBuiltSome($value)) {
                        self::replace($file, $value, $value->getArgs()[0]->value);
                    }
                }
            }
        }
    }

    /**
     * Every method of a named class with a parameter that takes a plain value as well as an Option of it.
     *
     * @param  TreeNodeIndex  $nodes
     * @return list<TreeMethod>
     */
    private static function methodsTakingEither(TreeNodeIndex $nodes): array
    {
        $methods = [];

        foreach ($nodes->nodesOf(ClassLike::class) as [$file, $class]) {
            $className = $class->namespacedName?->toString();

            foreach ($className === null ? [] : $class->getMethods() as $method) {
                if (array_any($method->params, self::takesEither(...))) {
                    $methods[] = new TreeMethod($file, $class, $className, $method);
                }
            }
        }

        return $methods;
    }

    /**
     * Whether the parameter takes a plain value as well as an Option of it.
     */
    private static function takesEither(Param $parameter): bool
    {
        $types = $parameter->type instanceof UnionType ? $parameter->type->types : [];

        return array_any($types, static fn (Node $joined): bool => $joined instanceof Name && $joined->getLast() === class_basename(Option::class));
    }

    /**
     * Refuses a type that joins an Option or the mark of a value that is left out, which one Option does not stand for.
     *
     * @param  Identifier|Name|ComplexType|null  $type
     *
     * @throws BlankDefaultLeft
     */
    private static function assertPlain(Identifier|Name|ComplexType|null $type): void
    {
        $types = $type instanceof UnionType ? $type->types : [];

        if (array_any($types, static fn (Node $joined): bool => $joined instanceof Name && in_array($joined->getLast(), self::JOINED_TYPES, true))) {
            throw BlankDefaultLeft::because('a type that joins an Option or a value that may be left out');
        }
    }

    /**
     * The type of the Option of a nullable type, as a doc comment writes it.
     */
    private static function optionTypeOf(Identifier|Name|ComplexType|null $type): string
    {
        $held = match (true) {
            $type instanceof NullableType => [$type->type],
            $type instanceof UnionType => array_filter($type->types, static fn (Node $joined): bool => ! $joined instanceof Identifier || $joined->toLowerString() !== 'null'),
            default => [],
        };

        $types = implode('|', array_map(new Standard()->prettyPrint(...), array_map(static fn (Node $joined): array => [$joined], $held)));

        return "Option<{$types}>";
    }

    /**
     * Puts the new node in the old one's place, links what stands below it and imports the classes it names.
     */
    private static function replace(TreeFile $file, Node $old, Node $new): void
    {
        $file->replace($old, $new);

        NodeReplacer::linkChildren($new);

        $file->importAll(OptionNodeBuilder::classesIn($new));
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a nullable property of a value class becomes an Option with its reads, its from() items and its clones',
                        new NullOptionWriter(),
                        [
                            'tests/Fixtures/RefactorTools/NullOptions/ParcelData.php',
                            'tests/Fixtures/RefactorTools/NullOptions/ParcelReader.php',
                        ],
                    ),
                ];
            }
        };
    }
}
