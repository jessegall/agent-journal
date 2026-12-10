<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TakesArguments;

/**
 * Puts an attribute on every class, interface, trait and enum of the tree that does not carry it yet, on a line of its
 * own above the declaration, adding only that text; narrow the tree with --in:
 *
 *   php tools/refactor add-attribute Deprecated --in=app/Bus [--apply]
 */
final class AddAttribute extends RefactorTool implements TakesArguments
{
    // ----------[ Steps ]----------

    /**
     * @param  string  $attribute  the attribute class to put on, fully qualified
     */
    public function __construct(private readonly string $attribute) {}

    public static function fromArguments(array $arguments): static
    {
        $named = array_filter($arguments, static fn (string $argument) => trim($argument) !== '' && ! str_starts_with($argument, '--'));
        $first = array_values($named)[0] ?? '';

        return new self(ltrim(trim($first), '\\'));
    }

    protected function steps(): array
    {
        return [
            $this->addAttributes(...),
        ];
    }

    private function addAttributes(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            $code = $file->committedCode();
            $positions = $this->positionsIn($file->statements);

            if ($positions !== []) {
                $file->rewriteText($this->inserted($code, $positions));
            }
        }
    }

    /**
     * Where each named type of the statements that lacks the attribute starts: before its first attribute group, or
     * before its first keyword when it has none.
     *
     * @param  list<Node>  $statements
     * @return list<int>
     */
    private function positionsIn(array $statements): array
    {
        $types = new NodeFinder()->findInstanceOf($statements, ClassLike::class);
        $positions = [];

        foreach ($types as $type) {
            if ($this->isAnonymous($type) || $this->carries($type)) {
                continue;
            }

            $positions[] = $type->getStartFilePos();
        }

        rsort($positions);

        return $positions;
    }

    private function isAnonymous(ClassLike $type): bool
    {
        return $type instanceof Class_ && $type->isAnonymous();
    }

    private function carries(ClassLike $type): bool
    {
        foreach ($type->attrGroups as $group) {
            if (array_any($group->attrs, fn (Attribute $each) => CodebaseTree::resolvedNameOf($each->name) === $this->attribute)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The code with the attribute's line put in at each position, the last first so earlier positions stay right.
     *
     * @param  list<int>  $positions
     */
    private function inserted(string $code, array $positions): string
    {
        foreach ($positions as $position) {
            $lineStart = strrpos(substr($code, 0, $position), "\n");
            $indent = substr($code, $lineStart === false ? 0 : $lineStart + 1, $position - ($lineStart === false ? 0 : $lineStart + 1));
            $line = "#[\\{$this->attribute}]\n{$indent}";
            $code = substr($code, 0, $position).$line.substr($code, $position);
        }

        return $code;
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a file with a class that carries another attribute and an interface that carries none.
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
                        'each named type gets the attribute on a line of its own, and an anonymous class none',
                        AddAttribute::fromArguments(['Deprecated']),
                        ['tests/Fixtures/RefactorTools/AddAttribute/Shelf.php'],
                    ),
                ];
            }
        };
    }
}
