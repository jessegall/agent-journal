<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Edits;

use App\Engine\Options\Option;
use Override;
use PhpParser\Node;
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
     * @param  list<string>  $interfaces  the interfaces to take off
     */
    public function __construct(private readonly array $interfaces) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $interfaces = array_map(static fn (string $argument) => ltrim(trim($argument), '\\'), $arguments);

        return new self(array_values(array_filter($interfaces)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->removeInterfaces(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function removeInterfaces(CodebaseTree $tree): void
    {
        foreach ($this->interfaces as $interface) {
            $short = ClassNameText::shortName($interface);

            foreach ($tree->files($short) as $file) {
                if ($file->hasNewCode()) {
                    continue;
                }

                $code = $file->committedCode();
                $cuts = self::cutsOf($file->statements, $code, $interface);

                if ($cuts !== []) {
                    $file->rewriteText(TextCutter::applied($code, $cuts));
                }
            }
        }
    }

    /**
     * The spans of the file's text that name the interface in an implements or extends list: the name with its comma,
     * or the whole clause when it is the only name.
     *
     * @param  list<Node>  $statements
     * @param  string  $code
     * @param  string  $interface
     * @return list<array{int, int}>
     */
    private static function cutsOf(array $statements, string $code, string $interface): array
    {
        $cuts = [];

        $declarations = new NodeFinder()->findInstanceOf($statements, ClassLike::class);

        foreach ($declarations as $declaration) {
            $names = self::interfaceNamesOf($declaration);

            foreach ($names as $name) {
                if (CodebaseTree::resolvedNameOf($name) !== $interface) {
                    continue;
                }

                $cuts[] = count($names) === 1
                    ? self::clauseOf($code, $name->getStartFilePos(), $name->getEndFilePos())
                    : TextCutter::listItemOf($code, $name->getStartFilePos(), $name->getEndFilePos());
            }
        }

        return $cuts;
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
     * The span of an implements or extends clause holding one name: from the space before its keyword to the name's
     * end.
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

        return [
            $start - $length,
            $end,
        ];
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a class implementing the interface beside another one.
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
                        RemoveInterface::fromArguments(['Tests\\Fixtures\\RefactorTools\\RemoveInterface\\Support\\Dropped']),
                        [
                            'tests/Fixtures/RefactorTools/RemoveInterface/Crate.php',
                        ],
                    ),
                ];
            }
        };
    }
}
