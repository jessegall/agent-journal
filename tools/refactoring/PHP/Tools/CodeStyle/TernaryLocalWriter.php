<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\YieldFrom;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\StandaloneTernaryValidator;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\LocalWriter;
use Tools\Refactoring\PHP\Support\NamedLocationList;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\ValueChangeReader;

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
        return new self(NamedLocationList::fromLines($arguments)->names);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->writeLocals(...)];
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
        $nested = [...$file->nodesOf(Ternary::class), ...$file->nodesOf(YieldFrom::class)];

        foreach ($nested as $expression) {
            if (StandaloneTernaryValidator::standsAlone($expression)) {
                continue;
            }

            $name = $this->nameOf($file, $expression);
            $statement = LocalWriter::statementOf($expression);

            $reason = match (true) {
                $name === null => 'no name: give it one in the --list file as <file>:<line> <name>',
                $statement === null => 'not in a statement of a function: write it by hand',
                default => self::unsafeReason($expression, $statement),
            };

            if ($reason !== null || $name === null || $statement === null) {
                fwrite(STDERR, "{$file->path}:{$expression->getStartLine()}\t{$reason}\n");

                continue;
            }

            LocalWriter::writeLocal($statement, $expression, $name);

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
     * Why writing the expression before its statement would change what runs, or null when it would not: a loop runs its
     * condition again, an elseif runs only when the branches before it do not, and a short-circuit or another ternary may
     * never run it.
     */
    private static function unsafeReason(Expr $expression, Stmt $statement): string|null
    {
        if (ValueChangeReader::changesBetween($statement, $expression, $statement->getStartFilePos(), $expression->getStartFilePos())) {
            return 'an earlier call or write may change it: write it by hand';
        }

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
                            'tests/Fixtures/RefactorTools/TernaryLocals/Greeting.php:67 greeting',
                        ]),
                        ['tests/Fixtures/RefactorTools/TernaryLocals/Greeting.php'],
                    ),
                ];
            }
        };
    }
}
