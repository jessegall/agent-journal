<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Edits;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use InvalidArgumentException;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\ClassNameWriter;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\NodeCopier;
use Tools\Refactoring\PHP\Support\NodeReplacer;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeValueTypeReader;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Puts another expression in the place of every call of a method, before the method goes. Each line of the list names
 * the class, the method with its parameters and the new expression, in which $this is the object the method was called
 * on and every class is written in full:
 *
 *   App\Shelf::titleOf($id) => $this->find($id, \App\ShelfFilters::all())->title
 *
 * $caller in it is the object that calls, such as the test: $caller->dispatch(new \App\CreateShelfCommand($title)).
 * A named argument whose value the call leaves out is left out. A call that leaves out any other value the expression
 * reads, one that spreads its arguments, or one that hands the method on is listed for a hand fix. A local that only
 * held the object goes with its last call, when a class alone looked it up: $shelf = $this->make(Shelf::class).
 */
final class CallReplacer extends RefactorTool implements ArgumentReceiver
{
    /**
     * A line of the list: the class, the method, its parameters and the new expression.
     */
    private const string LINE = '/^\\\\?([\w\\\\]+)::(\w+)\(([^)]*)\)\s*=>\s*(.+)$/';

    // ----------[ Steps ]----------

    /**
     * @param  array<string, array<string, array{list<string>, Expr}>>  $replacements  each method's parameter names and its new expression, by the method's name and the class's full name
     */
    public function __construct(private readonly array $replacements) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $parser = new ParserFactory()->createForNewestSupportedVersion();
        $replacements = [];

        foreach ($arguments as $argument) {
            if (preg_match(self::LINE, trim($argument), $match) !== 1) {
                throw new InvalidArgumentException(
                    "{$argument} is no line such as App\\Shelf::titleOf(\$id) => \$this->find(\$id)",
                );
            }

            [, $class, $method, $parameters, $expression] = $match;
            $statement = $parser->parse("<?php {$expression};")[0] ?? null;

            if (! $statement instanceof Expression) {
                throw new InvalidArgumentException("{$expression} is no expression");
            }

            preg_match_all('/\$(\w+)/', $parameters, $names);

            $replacements[$class][$method] = [$names[1], $statement->expr];
        }

        return new self($replacements);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->replaceCalls(...), $this->replaceConstructions(...), UnusedImportDropper::class];
    }

    /**
     * Replaces each call whose object the tree types as a listed class.
     */
    private function replaceCalls(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);
        $values = new TreeValueTypeReader($tree, $types);

        $names = array_merge(...array_map(array_keys(...), array_values($this->replacements)));
        $objects = [];

        foreach ($tree->nodesOf(MethodCall::class, array_values(array_unique($names))) as [$file, $call]) {
            $method = $call->name instanceof Identifier ? $call->name->toString() : 'unnamed';
            $type = in_array($method, $names, true) ? $values->typeOf($call->var) : null;
            $replacement = $this->replacements[$type ?? 'untyped'][$method] ?? null;

            if ($replacement !== null) {
                $objects[] = [$file, $call->var, self::methodOf($call)];

                self::replaceCall($file, $call, ...$replacement);
            }
        }

        foreach ($objects as [$file, $object, $owner]) {
            if ($object instanceof Variable && $owner !== null) {
                self::dropUnreadLocal($file, $owner, self::nameOf($object));
            }
        }
    }

    /**
     * The method of a class the node is written in; none outside one.
     */
    private static function methodOf(Node $node): ClassMethod|null
    {
        $holder = $node->getAttribute('parent');

        while ($holder instanceof Node && ! $holder instanceof ClassMethod) {
            $holder = $holder->getAttribute('parent');
        }

        return $holder;
    }

    /**
     * Takes out the statement that gives the local its object, when nothing else in the method names it and a class
     * alone looked the object up.
     */
    private static function dropUnreadLocal(TreeFile $file, ClassMethod $method, string $name): void
    {
        $finder = new NodeFinder();
        $isNamed = static fn (Variable $variable): bool => self::nameOf($variable) === $name;
        $places = array_filter($finder->findInstanceOf($method->stmts ?? [], Variable::class), $isNamed);
        $assignment = count($places) === 1 ? array_first($places)->getAttribute('parent') : null;
        $statement = $assignment instanceof Assign ? $assignment->getAttribute('parent') : null;

        if (! $statement instanceof Expression || ! self::isLookupByClass($assignment->expr)) {
            return;
        }

        $holder = $statement->getAttribute('parent');
        $isKept = static fn (Node $other): bool => $other !== $statement;

        $holder->stmts = array_values(array_filter($holder->stmts, $isKept));

        $file->markChanged();
    }

    /**
     * Whether the value is a call that gets nothing but the names of classes, such as $this->make(Shelf::class).
     */
    private static function isLookupByClass(Expr $value): bool
    {
        if (! $value instanceof CallLike || $value->isPartialFunctionApplication() || $value->getArgs() === []) {
            return false;
        }

        return array_all($value->getArgs(), self::isClassName(...));
    }

    /**
     * Whether the argument is the name of a class, such as Shelf::class.
     */
    private static function isClassName(Arg $argument): bool
    {
        $value = $argument->value;

        return $value instanceof ClassConstFetch
            && $value->name instanceof Identifier
            && $value->name->toString() === 'class';
    }

    /**
     * Replaces each new object of a class listed with its __construct.
     */
    private function replaceConstructions(CodebaseTree $tree): void
    {
        $constructed = array_filter($this->replacements, static fn (array $methods): bool => isset($methods['__construct']));

        if ($constructed === []) {
            return;
        }

        $shortNames = array_map(static fn (string $class): string => 'new '.array_last(explode('\\', $class)), array_keys($constructed));

        foreach ($tree->nodesOf(New_::class, $shortNames) as [$file, $new]) {
            $class = $new->class instanceof Name ? CodebaseTree::resolvedNameOf($new->class) : 'unnamed';

            if (isset($constructed[$class])) {
                self::replaceCall($file, $new, ...$constructed[$class]['__construct']);
            }
        }
    }

    /**
     * Puts the expression in the call's place, or lists the call when it does not give what the expression reads.
     *
     * @param  TreeFile  $file
     * @param  MethodCall|New_  $call
     * @param  list<string>  $parameters
     * @param  Expr  $expression
     */
    private static function replaceCall(TreeFile $file, MethodCall|New_ $call, array $parameters, Expr $expression): void
    {
        $handed = self::handedValuesOf($call, $parameters);
        $copy = NodeCopier::copyOf($expression);
        $holder = new Expression($copy);

        NodeReplacer::linkChildren($holder);

        self::leaveOut($holder, $handed);

        $variables = new NodeFinder()->findInstanceOf([$holder], Variable::class);
        $isGiven = static fn (Variable $variable): bool => isset($handed[self::nameOf($variable)]);

        $isPlain = ! $call->isPartialFunctionApplication() && ! array_any($call->getArgs(), self::isSpread(...));

        if (! $isPlain || ! array_all($variables, $isGiven)) {
            fwrite(STDERR, "by hand: {$file->path}:{$call->getStartLine()}\n");

            return;
        }

        foreach ($variables as $variable) {
            NodeReplacer::replace($variable, $handed[self::nameOf($variable)]);
        }

        ClassNameWriter::shortenNamesIn($file, $holder);

        $file->replace($call, $holder->expr);
    }

    /**
     * Whether the argument spreads a list or a map over the parameters.
     */
    private static function isSpread(Arg $argument): bool
    {
        return $argument->unpack;
    }

    /**
     * Takes each named argument out of the expression whose value is a variable the call gives nothing for.
     *
     * @param  Expression  $holder
     * @param  array<string, Expr>  $handed
     */
    private static function leaveOut(Expression $holder, array $handed): void
    {
        foreach (new NodeFinder()->findInstanceOf([$holder], CallLike::class) as $call) {
            if ($call->isPartialFunctionApplication()) {
                continue;
            }

            $kept = array_filter(
                $call->getArgs(),
                static fn (Arg $argument): bool => $argument->name === null
                    || ! $argument->value instanceof Variable
                    || isset($handed[self::nameOf($argument->value)]),
            );

            if (property_exists($call, 'args')) {
                $call->args = array_values($kept);
            }
        }
    }

    /**
     * What the call gives for each name the expression may read: its object as this, the calling one as caller, and its
     * arguments by the parameters they fill.
     *
     * @param  MethodCall|New_  $call
     * @param  list<string>  $parameters
     * @return array<string, Expr>
     */
    private static function handedValuesOf(MethodCall|New_ $call, array $parameters): array
    {
        $handed = ['caller' => new Variable('this')];

        if ($call instanceof MethodCall) {
            $handed['this'] = $call->var;
        }

        if ($call->isPartialFunctionApplication()) {
            return $handed;
        }

        foreach ($call->getArgs() as $position => $argument) {
            foreach (self::parameterAt($parameters, $position, Option::fromValue($argument->name)) as $name) {
                $handed[$name] = $argument->value;
            }
        }

        return $handed;
    }

    /**
     * The name of the variable; a text no parameter has for one whose name is worked out.
     */
    private static function nameOf(Variable $variable): string
    {
        if (is_string($variable->name)) {
            return $variable->name;
        }

        return '$';
    }

    /**
     * The parameter an argument fills: the one it names, or the one at its place.
     *
     * @param  list<string>  $parameters
     * @param  int  $position
     * @param  Option<Identifier>  $name
     * @return Option<string>
     */
    private static function parameterAt(array $parameters, int $position, Option $name = new None()): Option
    {
        foreach ($name as $named) {
            return new Some($named->toString());
        }

        return Option::fromArraysValue($parameters, $position);
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                        'Every call of the method becomes the new expression; the same method of another class stays.',
                        CallReplacer::fromArguments([
                            'Tests\Fixtures\RefactorTools\ReplaceCalls\Support\Shelf::titleOf($id) => $this->find($id, \Tests\Fixtures\RefactorTools\ReplaceCalls\Support\ShelfFilters::all())->title',
                        ]),
                        ['tests/Fixtures/RefactorTools/ReplaceCalls/Reader.php'],
                    ),
                    new ToolFixtureCase(
                        'A value the call leaves out is left out, the calling object does the work itself, and a local '
                            .'nothing reads any more goes.',
                        CallReplacer::fromArguments([
                            'Tests\Fixtures\RefactorTools\ReplaceCalls\Support\Shelf::create($title, $room) => $caller->keep(new \Tests\Fixtures\RefactorTools\ReplaceCalls\Support\NewShelf(title: $title, room: $room))',
                        ]),
                        ['tests/Fixtures/RefactorTools/ReplaceCalls/Maker.php'],
                    ),
                    new ToolFixtureCase(
                        'Every new object of the class becomes the new expression, also inside another one.',
                        CallReplacer::fromArguments([
                            'Tests\Fixtures\RefactorTools\ReplaceCalls\Support\NewShelf::__construct($title, $room) => \Tests\Fixtures\RefactorTools\ReplaceCalls\Support\NewShelf::titled($title, room: $room)',
                        ]),
                        ['tests/Fixtures/RefactorTools/ReplaceCalls/Builder.php'],
                    ),
                ];
            }
        };
    }
}
