<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Edits;

use App\Engine\Options\Option;
use InvalidArgumentException;
use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TextCutter;

/**
 * Takes an interface off every class, enum and interface that implements or extends it, cutting only its text; run
 * Pint after it for the imports left unused:
 *
 *   php tools/refactor remove-interface App\\Some\\Contract [--apply]
 */
final class RemoveInterface extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  non-empty-list<string>  $interfaces  the interfaces to take off
     */
    public function __construct(private readonly array $interfaces) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $interfaces = array_map(static fn (string $argument) => ltrim(trim($argument), '\\'), $arguments);

        $named = array_values(array_filter($interfaces));

        if ($named === []) {
            throw new InvalidArgumentException('Name the interface to take off.');
        }

        return new self($named);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->removeInterfaces(...)];
    }

    /**
     * Takes the interfaces off every file that names one of them.
     */
    private function removeInterfaces(CodebaseTree $tree): void
    {
        $shortNames = array_map(ClassNameText::shortName(...), $this->interfaces);

        foreach ($tree->files($shortNames) as $file) {
            $code = $file->committedCode();
            $cuts = [];

            foreach (new NodeFinder()->findInstanceOf($file->statements, ClassLike::class) as $declaration) {
                $cuts = [...$cuts, ...$this->cutsOf($declaration, $code)];
            }

            if ($cuts !== []) {
                $file->rewriteText(TextCutter::applied($code, $cuts));
            }
        }
    }

    /**
     * The spans of the declaration's implements or extends list that go: each name with the comma beside it that no
     * name that stays needs, or the whole clause when no name stays.
     *
     * @param  ClassLike  $declaration
     * @param  string  $code
     * @return list<array{int, int}>
     */
    private function cutsOf(ClassLike $declaration, string $code): array
    {
        $names = array_values(self::interfaceNamesOf($declaration));
        $kept = array_keys(array_filter($names, $this->stays(...)));

        if (count($kept) === count($names)) {
            return [];
        }

        if ($kept === []) {
            return [self::clauseOf($code, $names[0]->getStartFilePos(), array_last($names)->getEndFilePos())];
        }

        $lastKept = array_last($kept);
        $cuts = [];

        foreach (array_diff_key($names, array_flip($kept)) as $position => $name) {
            $cuts[] = $position < $lastKept
                ? [$name->getStartFilePos(), $names[$position + 1]->getStartFilePos() - 1]
                : [$names[$position - 1]->getEndFilePos() + 1, $name->getEndFilePos()];
        }

        return $cuts;
    }

    /**
     * Whether the name is none of the interfaces to take off.
     */
    private function stays(Name $name): bool
    {
        return ! in_array(CodebaseTree::resolvedNameOf($name), $this->interfaces, true);
    }

    /**
     * The interfaces the declaration implements, or extends when it is an interface itself; none for a trait.
     *
     * @param  ClassLike  $declaration
     * @return array<Name>
     */
    private static function interfaceNamesOf(ClassLike $declaration): array
    {
        if ($declaration instanceof Interface_) {
            return $declaration->extends;
        }

        if ($declaration instanceof Class_ || $declaration instanceof Enum_) {
            return $declaration->implements;
        }

        return [];
    }

    /**
     * The span of an implements or extends clause: from the space before its keyword to the end of its last name.
     *
     * @param  string  $code
     * @param  int  $start
     * @param  int  $end
     * @return array{int, int}
     */
    private static function clauseOf(string $code, int $start, int $end): array
    {
        $head = substr($code, 0, $start);

        preg_match('/\s+(?:implements|extends)\s+$/', $head, $clause);

        $length = Option::fromArraysValue($clause, 0)->map(strlen(...))->getOrElse(0);

        return [$start - $length, $end];
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a class implementing one interface to take off, or two, beside one that stays.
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
                        'the interface and its import go, and the other interface stays',
                        RemoveInterface::fromArguments([
                            'Tests\\Fixtures\\RefactorTools\\RemoveInterface\\Support\\Dropped',
                        ]),
                        ['tests/Fixtures/RefactorTools/RemoveInterface/Crate.php'],
                    ),
                    new ToolFixtureCase(
                        'two interfaces side by side both go in one run',
                        RemoveInterface::fromArguments([
                            'Tests\\Fixtures\\RefactorTools\\RemoveInterface\\Support\\Dropped',
                            'Tests\\Fixtures\\RefactorTools\\RemoveInterface\\Support\\Unused',
                        ]),
                        ['tests/Fixtures/RefactorTools/RemoveInterface/Barrel.php'],
                    ),
                ];
            }
        };
    }
}
