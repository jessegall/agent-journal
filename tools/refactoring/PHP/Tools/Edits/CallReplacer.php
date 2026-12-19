<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Edits;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use InvalidArgumentException;
use Override;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt\Expression;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\ClassNameText;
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
 * A call with fewer arguments than the expression reads, or one that hands the method on, is listed for a hand fix.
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
                throw new InvalidArgumentException("{$argument} is no line such as App\\Shelf::titleOf(\$id) => \$this->find(\$id)");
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
        return [$this->replaceCalls(...), UnusedImportDropper::class];
    }

    /**
     * Replaces each call whose object the tree types as a listed class.
     */
    private function replaceCalls(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);
        $values = new TreeValueTypeReader($tree, $types);

        foreach ($this->replacements as $class => $methods) {
            foreach ($tree->nodesOf(MethodCall::class, array_keys($methods)) as [$file, $call]) {
                $method = $call->name instanceof Identifier ? $call->name->toString() : 'unnamed';
                $type = isset($methods[$method]) ? $values->typeOf($call->var) : null;

                if ($type === $class) {
                    self::replaceCall($file, $call, ...$methods[$method]);
                }
            }
        }
    }

    /**
     * Puts the expression in the call's place, or lists the call when it does not give what the expression reads.
     *
     * @param  TreeFile  $file
     * @param  MethodCall  $call
     * @param  list<string>  $parameters
     * @param  Expr  $expression
     */
    private static function replaceCall(TreeFile $file, MethodCall $call, array $parameters, Expr $expression): void
    {
        $handed = self::handedValuesOf($call, $parameters);
        $copy = NodeCopier::copyOf($expression);
        $holder = new Expression($copy);

        NodeReplacer::linkChildren($holder);

        $variables = new NodeFinder()->findInstanceOf([$holder], Variable::class);
        $isGiven = static fn (Variable $variable): bool => isset($handed[self::nameOf($variable)]);

        if ($call->isPartialFunctionApplication() || ! array_all($variables, $isGiven)) {
            fwrite(STDERR, "by hand: {$file->path}:{$call->getStartLine()}\n");

            return;
        }

        foreach ($variables as $variable) {
            NodeReplacer::replace($variable, $handed[self::nameOf($variable)]);
        }

        foreach (new NodeFinder()->findInstanceOf([$holder], FullyQualified::class) as $name) {
            $file->import($name->toString());

            NodeReplacer::replace($name, new Name(ClassNameText::shortName($name->toString())));
        }

        $file->replace($call, $holder->expr);
    }

    /**
     * What the call gives for each name the expression may read: its object as this, and its arguments by the
     * parameters they fill.
     *
     * @param  MethodCall  $call
     * @param  list<string>  $parameters
     * @return array<string, Expr>
     */
    private static function handedValuesOf(MethodCall $call, array $parameters): array
    {
        $handed = ['this' => $call->var];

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
                ];
            }
        };
    }
}
