<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Frontend;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ComponentScript;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\Vue\VueTree;

/**
 * Fixes what ComponentSectionValidator finds: sorts the script of each component into its sections, writes their dividers
 * and takes out every other comment. A
 * component with a value that needs one of a later section is left, with what stands in the way.
 */
final class ComponentSectioner extends RefactorTool
{
    private const string FOLDER = 'tests/Fixtures/RefactorTools/ComponentSections/resources/js/components/list';

    // ----------[ Steps ]----------

    #[Override]
    protected function steps(): array
    {
        return [$this->sortScripts(...)];
    }

    private function sortScripts(CodebaseTree $tree): void
    {
        $files = VueTree::of($tree);

        foreach ($files->paths() as $path) {
            $code = $files->codeOf($path);
            $conflicts = ComponentScript::of($code)?->conflicts() ?? [];
            $tidied = ComponentScript::tidied($code);

            foreach ($conflicts as $conflict) {
                echo "left, {$path}:{$conflict}\n";
            }

            if ($conflicts === [] && $tidied !== $code) {
                $files->write($path, $tidied);
            }
        }
    }

    // ----------[ Tests ]----------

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
                        'Each statement goes to its section, the dividers are written and other comments are gone.',
                        new ComponentSectioner(),
                        ["{$this->folder}/NoteList.vue"],
                    ),
                    new ToolFixtureCase(
                        'A value that needs a computed one of a later section stays where it is.',
                        new ComponentSectioner(),
                        ["{$this->folder}/NoteSearch.vue"],
                    ),
                    new ToolFixtureCase(
                        'A type written over several lines stays whole.',
                        new ComponentSectioner(),
                        ["{$this->folder}/NoteFilter.vue"],
                    ),
                ];
            }
        };
    }
}
