<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Generator;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt;
use PhpParser\Node\VariadicPlaceholder;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\ParentConnectingVisitor;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\MethodExtraction;
use Tools\Refactoring\PHP\Support\NamedLocationList;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeTypeReader;

/**
 * Fixes what NestedClosuresTest finds: moves what it flags into a private method named by hand. A closure that holds
 * another closure becomes the method, and a loop given a closure as one side of a condition becomes a method that
 * answers it. A place the tree cannot type is listed on stderr. Given as lines `<file>:<line> <name>` of a --list file.
 */
final class ClosureNamer extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  array<string, list<int>>  $locations  the flagged lines, by file path from the project
     * @param  array<string, string>  $names  the name chosen for each, by "file:line"
     * @param  string  $root
     */
    public function __construct(
        private readonly array $locations,
        private readonly array $names,
        private readonly string $root,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $list = NamedLocationList::fromLines($arguments);

        return new self($list->locations, $list->names, dirname(__DIR__, 5));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->nameClosures(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function nameClosures(CodebaseTree $tree): void
    {
        foreach ($this->flaggedFiles($tree) as $file) {
            foreach ($this->sitesIn($file, true) as $site) {
                $this->move($file, $site);
            }
        }
    }

    /**
     * The files that hold a closure or a call starting on a flagged line.
     *
     * @param  CodebaseTree  $tree
     * @return Generator<mixed, TreeFile>
     */
    private function flaggedFiles(CodebaseTree $tree): Generator
    {
        $lines = array_merge(...array_values($this->locations));

        $holds = static fn (array $statements): bool => new NodeFinder()->findFirst(
            $statements,
            static fn (Node $node): bool => ($node instanceof Closure || $node instanceof ArrowFunction || $node instanceof Expr\CallLike)
                && in_array($node->getStartLine(), $lines, true),
        ) !== null;

        foreach ($tree->files(null, $holds) as $file) {
            if ($this->linesOf($file) !== []) {
                yield $file;
            }
        }
    }

    /**
     * @param  TreeFile  $file
     * @return list<int>
     */
    private function linesOf(TreeFile $file): array
    {
        return $this->locations[substr($file->path, strlen($this->root) + 1)] ?? [];
    }

    /**
     * The places to move: on each flagged line, the outer closure that holds another, or the loop that is one side of
     * a condition. With reporting on, a place that cannot move is named on the error output, and one without a name
     * is shown on the output.
     *
     * @param  TreeFile  $file
     * @param  bool  $isReporting
     * @return list<array<string, mixed>>
     */
    private function sitesIn(TreeFile $file, bool $isReporting = false): array
    {
        $relative = substr($file->path, strlen($this->root) + 1);
        $sites = [];

        foreach ($this->linesOf($file) as $line) {
            $location = "{$relative}:{$line}";
            $node = self::outerClosureAt($file->statements, $line) ?? self::loopAt($file->statements, $line);
            $name = $this->names[$location] ?? null;
            $class = $node === null ? null : MethodExtraction::classOf($node);
            $method = $node === null ? null : MethodExtraction::enclosingMethodOf($node);
            $statement = $node === null ? null : MethodExtraction::statementOf($node);

            $reason = match (true) {
                $node === null => 'no closure or loop starts here: move it by hand',
                $name === null => 'no name given',
                $class === null || $method === null => 'not in a class method',
                $statement === null => 'inside an arrow function: move the outer one first',
                $class->getMethod($name) !== null || MethodExtraction::isInherited($class, $name) => "a method {$name} already exists",
                self::isByReference($node) => 'it takes a variable by reference: move it by hand',
                default => null,
            };

            if ($reason !== null) {
                if ($isReporting) {
                    $this->say($file, $location, $node, $reason);
                }

                continue;
            }

            $isClosure = $node instanceof Closure || $node instanceof ArrowFunction;

            $sites[] = [
                'place' => $location,
                'node' => $node,
                'name' => $name,
                'variables' => self::capturedBy($node),
                'parameters' => $isClosure ? $node->params : [],
                'statement' => $statement,
                'class' => $class,
                'method' => $method,
                'isClosure' => $isClosure,
                'isStatic' => $method->isStatic() || MethodExtraction::isInStaticClosure($node) || ($isClosure && $node->static),
            ];
        }

        return $sites;
    }

    /**
     * Names a place that stays, and shows it with its method and text when it needs a name.
     */
    private function say(TreeFile $file, string $location, Node|null $node, string $reason): void
    {
        fwrite(STDERR, "{$location}\t{$reason}\n");

        if ($reason === 'no name given' && $node !== null) {
            $text = (string) preg_replace('/\s+/', ' ', MethodExtraction::textOf($file->code, $node));

            echo "{$location}\t".MethodExtraction::enclosingMethodOf($node)?->name->toString()."\t".substr($text, 0, 170)."\n";
        }
    }

    /**
     * The outermost closure starting on the line that holds another closure.
     *
     * @param  array<Node>  $statements
     * @param  int  $line
     * @return Closure|ArrowFunction|null
     */
    private static function outerClosureAt(array $statements, int $line): Closure|ArrowFunction|null
    {
        $finder = new NodeFinder();

        foreach ($finder->findInstanceOf($statements, FunctionLike::class) as $closure) {
            if (! $closure instanceof Closure && ! $closure instanceof ArrowFunction) {
                continue;
            }

            if ($closure->getStartLine() !== $line) {
                continue;
            }

            $body = $closure instanceof ArrowFunction ? [$closure->expr] : $closure->stmts;
            $holds = $finder->findFirst($body, static fn (Node $node) => $node instanceof Closure || $node instanceof ArrowFunction);

            if ($holds !== null) {
                return $closure;
            }
        }

        return null;
    }

    /**
     * The call given a closure that starts on the line as one side of an && or ||.
     *
     * @param  array<Node>  $statements
     * @param  int  $line
     * @return Expr\CallLike|null
     */
    private static function loopAt(array $statements, int $line): Expr\CallLike|null
    {
        foreach (new NodeFinder()->findInstanceOf($statements, BinaryOp::class) as $condition) {
            $isCondition = $condition instanceof BinaryOp\BooleanAnd || $condition instanceof BinaryOp\BooleanOr;

            foreach ($isCondition ? [
                $condition->left,
                $condition->right,
            ] : [] as $side) {
                $side = $side instanceof Expr\BooleanNot ? $side->expr : $side;

                if ($side instanceof Expr\CallLike && self::takesClosure($side) && $side->getStartLine() === $line) {
                    return $side;
                }
            }
        }

        return null;
    }

    /**
     * @param  Expr\CallLike  $call
     * @return bool
     */
    private static function takesClosure(Expr\CallLike $call): bool
    {
        return ! $call->isPartialFunctionApplication() && array_any(
            $call->getArgs(),
            static fn (Arg $argument) => $argument->value instanceof Closure || $argument->value instanceof ArrowFunction,
        );
    }

    /**
     * The variables the node takes from around it: a closure's use list, or what an arrow function or a loop reads
     * that it neither declares as a parameter nor assigns itself.
     *
     * @param  Node  $node
     * @return list<string>
     */
    private static function capturedBy(Node $node): array
    {
        if ($node instanceof Closure) {
            $usedVariables = array_map(static fn (Expr\ClosureUse $use): Expr\Variable => $use->var, $node->uses);

            return self::namesOf($usedVariables);
        }

        $parameters = $node instanceof ArrowFunction ? $node->params : [];
        $parameterNames = array_map(RelationApiWriter::parameterName(...), $parameters);
        $assigned = [];

        foreach (new NodeFinder()->findInstanceOf([$node], Expr\Assign::class) as $assign) {
            $assignedVariables = new NodeFinder()->findInstanceOf([$assign->var], Expr\Variable::class);

            array_push($assigned, ...self::namesOf($assignedVariables));
        }

        return array_values(array_diff(MethodExtraction::variablesIn($node), $parameterNames, $assigned));
    }

    /**
     * The names of the variables written with a plain name, leaving out a variable named by an expression, such as
     * $$name.
     *
     * @param  array<Expr\Variable>  $variables
     * @return list<string>
     */
    private static function namesOf(array $variables): array
    {
        $names = [];

        foreach ($variables as $variable) {
            if (is_string($variable->name)) {
                $names[] = $variable->name;
            }
        }

        return $names;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isByReference(Node $node): bool
    {
        $uses = $node instanceof Closure ? $node->uses : [];

        return array_any($uses, static fn (Expr\ClosureUse $use) => $use->byRef);
    }

    /**
     * Moves the place into a private method and puts a call in its place, when the tree gives all the types it needs.
     *
     * @param  TreeFile  $file
     * @param  array<string, mixed>  $site
     */
    private function move(TreeFile $file, array $site): void
    {
        $node = $site['node'];
        $types = self::typesOf($site);
        $count = count($site['variables']);
        $untyped = array_filter($site['parameters'], static fn (Param $parameter) => $parameter->type === null);
        $missing = array_filter(range(0, $count), static fn (int $location) => ! isset($types[$location]));

        if ($missing !== [] || $untyped !== []) {
            $unknown = TreeTypeReader::unknownSegmentOf($site, (int) array_key_first($missing));
            $why = $untyped !== [] ? 'a parameter of the closure has no type' : "the type of {$unknown} cannot be told from the tree";

            fwrite(STDERR, "{$site['place']}\ttyped: {$why}\n");

            return;
        }

        $builderDocumentation = self::enclosingBuilderDocument($node);
        $returnDescription = $types[$count];
        $tags = $site['isClosure'] ? self::parameterDocumentsOf($site['parameters'], $builderDocumentation) : [];
        $parameters = array_map(static fn (Param $parameter) => clone $parameter, $site['parameters']);

        foreach ($site['variables'] as $location => $variable) {
            [$native, $documented, $classes] = MethodExtraction::nativeTypeOf($types[$location]);

            $file->importAll($classes);

            $parameters[] = new Param(new Expr\Variable($variable), null, new Identifier($native));

            if ($documented !== null) {
                $tags[] = "@param  {$documented}  \${$variable}";
            }
        }

        [$returnType, $returnDocumented, $returnClasses] = $this->returnOf($node, $returnDescription);

        $file->importAll($returnClasses);

        if ($returnDocumented === null && $returnType instanceof Identifier && $returnType->name === 'Builder') {
            $returnDocumented = $builderDocumentation;
        }

        if ($returnDocumented !== null) {
            $tags[] = "@return {$returnDocumented}";
        }

        $method = self::methodOf($site, $parameters, $returnType, $tags);
        $call = self::callOf($site);

        $file->replace($node, $call);

        $site['class']->stmts[] = $method;

        new NodeTraverser(new ParentConnectingVisitor())->traverse([$method]);

        $method->setAttribute('parent', $site['class']);

        $file->markChanged();
    }

    /**
     * The return type a closure declares, or the one the tree gives; a native type, its doc type and its classes.
     *
     * @param  Node  $node
     * @param  string  $described
     * @return array{Identifier|Name|ComplexType, string|null, list<string>}
     */
    private function returnOf(Node $node, string $described): array
    {
        if (($node instanceof Closure || $node instanceof ArrowFunction) && $node->returnType !== null) {
            return [
                $node->returnType,
                null,
                [],
            ];
        }

        [$native, $documented, $classes] = MethodExtraction::nativeTypeOf($described);

        return [
            new Identifier($native),
            $documented,
            $classes,
        ];
    }

    /**
     * What takes the place's place: a first-class callable when the closure reads nothing around it, a short arrow
     * that hands the method what it reads otherwise, and the method's answer for a loop.
     *
     * @param  array<string, mixed>  $site
     * @return Expr
     */
    private static function callOf(array $site): Expr
    {
        $parameterNames = array_map(RelationApiWriter::parameterName(...), $site['parameters']);
        $parameterArguments = array_map(static fn (string $name) => new Arg(new Expr\Variable($name)), $parameterNames);
        $variableArguments = array_map(static fn (string $variable) => new Arg(new Expr\Variable($variable)), $site['variables']);
        $isCallable = $site['isClosure'] && $site['variables'] === [];

        $arguments = $isCallable ? [new VariadicPlaceholder()] : [
            ...$parameterArguments,
            ...$variableArguments,
        ];

        $call = $site['isStatic']
            ? new Expr\StaticCall(new Name('self'), $site['name'], $arguments)
            : new Expr\MethodCall(new Expr\Variable('this'), $site['name'], $arguments);

        if (! $site['isClosure'] || $isCallable) {
            return $call;
        }

        $parameters = array_map(static fn (Param $parameter) => clone $parameter, $site['parameters']);

        return new ArrowFunction(['static' => $site['isStatic'], 'params' => $parameters, 'expr' => $call]);
    }

    /**
     * The private method: a closure's body as its own, or the loop as its answer.
     *
     * @param  array<string, mixed>  $site
     * @param  array<Param>  $parameters
     * @param  Identifier|Name|ComplexType  $returnType
     * @param  list<string>  $tags
     * @return Stmt\ClassMethod
     */
    private static function methodOf(array $site, array $parameters, Identifier|Name|ComplexType $returnType, array $tags): Stmt\ClassMethod
    {
        $node = $site['node'];
        $value = $node instanceof ArrowFunction ? $node->expr : $node;
        $isVoid = $returnType instanceof Identifier && in_array($returnType->name, ['void', 'never'], true);

        $statements = match (true) {
            $node instanceof Closure => $node->stmts,
            $isVoid => [new Stmt\Expression($value)],
            default => [new Stmt\Return_($value)],
        };

        $flags = Modifiers::PRIVATE | ($site['isStatic'] ? Modifiers::STATIC : 0);

        $method = new Stmt\ClassMethod($site['name'], [
            'flags' => $flags,
            'params' => $parameters,
            'returnType' => $returnType,
            'stmts' => $statements,
        ]);

        if ($tags !== []) {
            $method->setDocComment(new Doc("/**\n * ".implode("\n * ", $tags)."\n */"));
        }

        return $method;
    }

    /**
     * A doc line for each closure parameter declared Builder, with the query builder type the enclosing method
     * documents, such as Builder<Task>.
     *
     * @param  list<Param>  $parameters
     * @param  string|null  $builderDocumentation  the query builder type the enclosing method documents
     * @return list<string>
     */
    private static function parameterDocumentsOf(array $parameters, string|null $builderDocumentation = null): array
    {
        $documentation = [];

        foreach ($parameters as $parameter) {
            $isBuilder = $parameter->type instanceof Name && $parameter->type->getLast() === 'Builder';
            $name = RelationApiWriter::parameterName($parameter);

            if ($isBuilder && $builderDocumentation !== null) {
                $documentation[] = "@param  {$builderDocumentation}  \${$name}";
            }
        }

        return $documentation;
    }

    /**
     * The query builder type the enclosing method documents for its builder, such as Builder<self>, which a closure
     * on that query receives.
     */
    private static function enclosingBuilderDocument(Node $node): string|null
    {
        $comment = MethodExtraction::enclosingMethodOf($node)?->getDocComment();

        if ($comment !== null && preg_match('/@param\s+(Builder<[^>]+>)\s+\$/', $comment->getText(), $match) === 1) {
            return $match[1];
        }

        return null;
    }

    /**
     * The types of the variables the place takes by position, and its value's last, given by the tree alone: a
     * closure's value is its return type. A position the tree cannot type is left out.
     *
     * @param  array<string, mixed>  $site
     * @return array<int, string>
     */
    private static function typesOf(array $site): array
    {
        $types = [];

        foreach ($site['variables'] as $location => $variable) {
            $type = TreeTypeReader::variableTypeOf($variable, $site['node'], $site['class']);

            if ($type !== null) {
                $types[$location] = $type;
            }
        }

        $value = $site['isClosure'] ? self::closureReturnTypeOf($site['node'], $site['class']) : TreeTypeReader::valueTypeOf($site['node'], $site['class']);

        if ($value !== null) {
            $types[count($site['variables'])] = $value;
        }

        return $types;
    }

    /**
     * What a closure returns: the type it declares, or the type of an arrow function's value.
     */
    private static function closureReturnTypeOf(Closure|ArrowFunction $closure, Stmt\Class_|Stmt\Trait_|Stmt\Enum_ $class): string|null
    {
        return match (true) {
            $closure->returnType !== null => TreeTypeReader::declaredTypeOf($closure->returnType, $class),
            $closure instanceof ArrowFunction => TreeTypeReader::valueTypeOf($closure->expr, $class),
            default => null,
        };
    }

    // ----------[ Tests ]----------

    /**
     * A closure that holds another closure and a loop given a closure as one side of a condition each become a private
     * method; a line with neither is left alone. Nothing is written.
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
                        'A closure that holds another closure becomes a static method.',
                        ClosureNamer::fromArguments(['tests/Fixtures/RefactorTools/NameClosures/Grid.php:18 copyRow']),
                        [
                            'tests/Fixtures/RefactorTools/NameClosures/Grid.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'A loop given a closure as one side of a condition becomes a method that answers it.',
                        ClosureNamer::fromArguments(['tests/Fixtures/RefactorTools/NameClosures/Finder.php:19 hasMatchingName']),
                        [
                            'tests/Fixtures/RefactorTools/NameClosures/Finder.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'A flagged line that holds no closure leaves the file alone.',
                        ClosureNamer::fromArguments(['tests/Fixtures/RefactorTools/NameClosures/Plain.php:14 anything']),
                        [
                            'tests/Fixtures/RefactorTools/NameClosures/Plain.php',
                        ],
                    ),
                ];
            }
        };
    }
}
