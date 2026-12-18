<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Edits;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TextCutter;

/**
 * Takes every use of an attribute class off what carries it, cutting only its text; run Pint after it for the imports
 * left unused:
 *
 *   php tools/refactor remove-attribute App\\Some\\Attribute [--folder=Commands] [--apply]
 *
 * --folder takes them off only the classes whose path holds a folder of that name.
 */
final class RemoveAttribute extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  list<string>  $attributes  the attribute classes to take off
     * @param  Option<string>  $folder  a folder name a class's path must hold; none for every class
     */
    public function __construct(private readonly array $attributes, private readonly Option $folder = new None()) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $folder = new None();
        $attributes = [];

        foreach ($arguments as $argument) {
            if (str_starts_with($argument, '--folder=')) {
                $folder = Option::fromValue(substr($argument, 9));
            } elseif (Option::fromValue(trim($argument))->isDefined() && ! str_starts_with($argument, '--')) {
                $attributes[] = ltrim(trim($argument), '\\');
            }
        }

        return new self($attributes, $folder);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->removeAttributes(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function removeAttributes(CodebaseTree $tree): void
    {
        foreach ($this->attributes as $attribute) {
            $short = ClassNameText::shortName($attribute);

            foreach ($tree->files($short) as $file) {
                if ($file->hasNewCode()) {
                    continue;
                }

                $isOutside = $this->isOutsideFolder($file->path);
                $code = $file->committedCode();
                $cuts = $isOutside ? [] : self::cutsOf($file->statements, $code, $attribute);

                if ($cuts !== []) {
                    $file->rewriteText(TextCutter::applied($code, $cuts));
                }
            }
        }
    }

    /**
     * Whether the path lies outside the folder the attribute is taken off in; no path does without a folder.
     */
    private function isOutsideFolder(string $path): bool
    {
        foreach ($this->folder as $folder) {
            return ! str_contains($path, "/{$folder}/");
        }

        return false;
    }

    /**
     * The spans of the file's text that hold the attribute: a whole group on lines of its own with those lines, or
     * the attribute and its comma inside a group that keeps others. Only these characters change, so the rest of the
     * file keeps its layout.
     *
     * @param  list<Node>  $statements
     * @param  string  $code
     * @param  string  $attribute
     * @return list<array{int, int}>
     */
    private static function cutsOf(array $statements, string $code, string $attribute): array
    {
        $cuts = [];
        $groups = new NodeFinder()->findInstanceOf($statements, AttributeGroup::class);

        foreach ($groups as $group) {
            $carried = array_filter($group->attrs, static fn (Attribute $each) => CodebaseTree::resolvedNameOf($each->name) === $attribute);

            if ($carried === []) {
                continue;
            }

            if (count($carried) === count($group->attrs)) {
                $cuts[] = TextCutter::linesOf($code, $group->getStartFilePos(), $group->getEndFilePos());

                continue;
            }

            foreach ($carried as $each) {
                $cuts[] = TextCutter::listItemOf($code, $each->getStartFilePos(), $each->getEndFilePos());
            }
        }

        return $cuts;
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a class carrying the attribute beside another one.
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
                        'the attribute and its import go, and the other attribute stays',
                        RemoveAttribute::fromArguments(['Tests\\Fixtures\\RefactorTools\\RemoveAttribute\\Support\\Marked']),
                        [
                            'tests/Fixtures/RefactorTools/RemoveAttribute/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
