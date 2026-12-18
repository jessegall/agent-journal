<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Options\Option;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\YieldFrom;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\StandaloneTernaryValidator;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what StandaloneTernaryValidator finds: writes each ternary or yield from inside a larger expression as a local
 * just before its statement, under the name the --list file gives it as `<file>:<line> <name>`, and uses the local
 * where it stood. One with no name, or whose move would change what runs, is listed on the error output instead.
 */
final class TernaryLocalWriter extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  array<string, string>  $names  the local's name, by "file:line"
     */
    public function __construct(private readonly array $names) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $names = [];

        foreach ($arguments as $line) {
            [$location, $name] = preg_split('/\s+/', trim($line), 2) + [1 => ''];

            if (Option::fromText($name)->isDefined()) {
                $names[$location] = $name;
            }
        }

        return new self($names);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeLocals(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function writeLocals(CodebaseTree $tree): void
    {
        foreach ($tree->files('?') as $file) {
            $this->writeLocalsIn($file);
        }
    }

    /**
     * Writes each nested ternary or yield from of the file that has a name and moves safely as a local.
     */
    private function writeLocalsIn(TreeFile $file): void
    {
        $nested = [
            ...$file->nodesOf(Ternary::class),
            ...$file->nodesOf(YieldFrom::class),
        ];

        foreach ($nested as $expression) {
            if (StandaloneTernaryValidator::standsAlone($expression)) {
                continue;
            }

            $name = $this->nameOf($file, $expression);
            $statement = self::statementOf($expression);

            $reason = match (true) {
                $name === null => 'no name: give it one in the --list file as <file>:<line> <name>',
                $statement === null => 'not in a statement of a function: write it by hand',
                default => self::unsafeReason($expression, $statement),
            };

            if ($reason !== null || $name === null || $statement === null) {
                fwrite(STDERR, "{$file->path}:{$expression->getStartLine()}\t{$reason}\n");

                continue;
            }

            self::writeLocal($statement, $expression, $name);

            $file->markChanged();
        }
    }

    /**
     * The name the --list file gives the expression, by its file and line.
     */
    private function nameOf(TreeFile $file, Expr $expression): string|null
    {
        foreach ($this->names as $location => $name) {
            [$path, $line] = explode(':', $location) + [1 => '0'];

            if (str_ends_with($file->path, $path) && (int) $line === $expression->getStartLine()) {
                return $name;
            }
        }

        return null;
    }

    /**
     * Puts `$name = <expression>;` before the statement and the local in the expression's place.
     */
    private static function writeLocal(Stmt $statement, Expr $expression, string $name): void
    {
        $holder = $expression->getAttribute('parent');
        $assignment = new Expr\Assign(new Expr\Variable($name), $expression);
        $assigned = new Stmt\Expression($assignment);
        $container = $statement->getAttribute('parent');
        $local = new Expr\Variable($name);

        $local->setAttribute('parent', $holder);

        foreach ($holder->getSubNodeNames() as $property) {
            if ($expression === $holder->$property) {
                $holder->$property = $local;
            }
        }

        // Printed afresh, the node drops the brackets that held the expression, such as ($greeting)->phrase().
        $holder->setAttribute('origNode', null);

        $expression->setAttribute('parent', $assignment);
        $assignment->setAttribute('parent', $assigned);
        $assigned->setAttribute('parent', $container);

        foreach ($container->getSubNodeNames() as $property) {
            $statements = is_array($container->$property) ? array_values($container->$property) : [];
            $position = array_search($statement, $statements, true);

            if ($position !== false) {
                array_splice($container->$property, $position, 0, [$assigned]);

                return;
            }
        }
    }

    /**
     * The statement the expression stands in, directly in a list of statements; none inside an arrow function or a
     * closure's expression, which have no statement to stand before.
     */
    private static function statementOf(Node $node): Stmt|null
    {
        for ($child = $node, $parent = $node->getAttribute('parent'); $parent instanceof Node; $child = $parent, $parent = $parent->getAttribute('parent')) {
            if ($parent instanceof Expr\ArrowFunction) {
                return null;
            }

            if ($child instanceof Stmt && ($parent instanceof Stmt || $parent instanceof FunctionLike)) {
                return $child;
            }
        }

        return null;
    }

    /**
     * Why writing the expression before its statement would change what runs, or null when it would not: a loop runs its
     * condition again, an elseif runs only when the branches before it do not, and a short-circuit or another ternary may
     * never run it.
     */
    private static function unsafeReason(Expr $expression, Stmt $statement): string|null
    {
        $child = $expression;

        for ($node = $expression->getAttribute('parent'); $node !== $statement; $child = $node, $node = $node->getAttribute('parent')) {
            $isSkippable = $node instanceof Ternary
                || $node instanceof Expr\Match_
                || (($node instanceof BinaryOp\BooleanAnd || $node instanceof BinaryOp\BooleanOr
                    || $node instanceof BinaryOp\LogicalAnd || $node instanceof BinaryOp\LogicalOr
                    || $node instanceof BinaryOp\Coalesce) && $node->right === $child);

            if ($isSkippable || $node instanceof Stmt\ElseIf_) {
                return 'it may not run where it stands: write it by hand';
            }
        }

        $isLoop = $statement instanceof Stmt\While_ || $statement instanceof Stmt\Do_ || $statement instanceof Stmt\For_;

        if ($isLoop) {
            return 'a loop runs it again on each pass: write it by hand';
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: named ternaries and a yield from become locals, one with no name stays.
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
                        'a named ternary or yield from inside a larger expression becomes a local, one with no name stays',
                        TernaryLocalWriter::fromArguments([
                            'tests/Fixtures/RefactorTools/TernaryLocals/Greeting.php:19 words',
                            'tests/Fixtures/RefactorTools/TernaryLocals/Greeting.php:27 greeting',
                            'tests/Fixtures/RefactorTools/TernaryLocals/Greeting.php:45 answer',
                        ]),
                        [
                            'tests/Fixtures/RefactorTools/TernaryLocals/Greeting.php',
                        ],
                    ),
                ];
            }
        };
    }
}
