<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Frontend;

use App\Engine\Options\None;
use App\Engine\Parsing\MatchRemover;
use Illuminate\Support\Str;
use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ComponentScript;
use Tests\Architecture\Support\DerivedProperty;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\Vue\VueFile;
use Tools\Refactoring\PHP\Support\Vue\VueTree;

/**
 * Fixes what DerivedPropertyValidator finds: moves a computed value from a component to the one child that gets it, which is given
 * all the value is made of. A value something else uses too is left.
 */
final class DerivedPropertyMover extends RefactorTool
{
    /**
     * The folder.
     */
    private const string FOLDER = 'tests/Fixtures/RefactorTools/DerivedProperties/resources/js/components/list';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->moveValues(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function moveValues(CodebaseTree $tree): void
    {
        $files = VueTree::of($tree);

        foreach ($files->paths() as $path) {
            foreach (DerivedProperty::in($files->codeOf($path)) as $property) {
                $this->move($property, new VueFile($path, $files->codeOf($path)), $files);
            }
        }
    }

    /**
     * @param  DerivedProperty  $property
     * @param  VueFile  $parent
     * @param  VueTree  $files
     * @return void
     */
    private function move(DerivedProperty $property, VueFile $parent, VueTree $files): void
    {
        $import = $parent->importOf($property->child);
        $path = $import === null ? null : $parent->targetOf($import->specifier);
        $child = $path === null ? new None() : $files->writtenCodeOf($path);
        $attribute = ':'.Str::kebab($property->property)."=\"{$property->property}\"";
        $isOnlyThere = preg_match_all("/\\b{$property->property}\\b/", $parent->code) === 2;

        if ($path === null || $child->isEmpty() || ! $isOnlyThere || $this->countUses($property->child, $files) !== 1) {
            echo "left, something else uses {$property->property} or {$property->child} too: {$parent->path}:{$property->line}\n";

            return;
        }

        $files->write($path, self::withValue($child->get(), $property));

        $withoutStatement = Str::remove($property->statement->code."\n", $parent->code);
        $withoutProperty = MatchRemover::remove('/\s+'.preg_quote($attribute, '/').'/', $withoutStatement);

        $files->write($parent->path, ComponentScript::tidied($withoutProperty));
    }

    /**
     * How many places of the tree draw the component.
     */
    private function countUses(string $component, VueTree $files): int
    {
        $counts = array_map(
            static fn (string $path): int => (int) preg_match_all("/<{$component}\\b/", $files->codeOf($path)),
            $files->paths(),
        );

        return array_sum($counts);
    }

    /**
     * The code without the first stretch the pattern matches; the code as it is when nothing matches.
     */
    private static function withoutFirstMatch(string $pattern, string $code): string
    {
        if (preg_match($pattern, $code, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return $code;
        }

        [$found, $start] = $match[0];

        return substr($code, 0, $start).substr($code, $start + strlen($found));
    }

    /**
     * The child with the value in its script in place of its prop.
     */
    private static function withValue(string $code, DerivedProperty $property): string
    {
        $withoutProperty = self::withoutFirstMatch("/\\b{$property->property}\\??: [^;}]+;?\\s*/", $code);
        $named = (string) preg_replace('/^defineProps</m', 'const props = defineProps<', $withoutProperty);
        $statement = $property->statement->code;
        $hasComputed = preg_match('/import \{[^}]*\bcomputed\b/', $named) === 1;
        $opening = $hasComputed ? '$1' : "\$1import { computed } from \"vue\";\n";

        return ComponentScript::tidied((string) preg_replace(
            [
                '/(<script setup[^>]*>\n)/',
                '~</script>~',
            ],
            [
                $opening,
                strtr($statement, ['$' => '\\$'])."\n</script>",
            ],
            $named,
            1,
        ));
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class(self::FOLDER) extends RefactorToolTestCase
        {
            public function __construct(private readonly string $folder) {}

            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'The child works the value out itself, and its prop and the value of the parent are gone.',
                        new DerivedPropertyMover(),
                        [
                            "{$this->folder}/NotePage.vue",
                            "{$this->folder}/NoteText.vue",
                        ],
                    ),
                ];
            }
        };
    }
}
