<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ShellJqStarts;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Gives every start of jq in a shell script the setting that gives it no home folder. Arguments name the folders and
 * files to change; without them it changes the scripts that ship.
 */
final class JqHomeSetter extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  Option<list<string>>  $paths  the folders and files, relative to the project
     */
    public function __construct(private readonly Option $paths = new None()) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        return new self($arguments === [] ? new None() : new Some($arguments));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->addSetting(...)];
    }

    /**
     * Writes the setting before each command that starts jq without it.
     */
    private function addSetting(CodebaseTree $tree): void
    {
        $root = dirname(__DIR__, 5);

        foreach ($this->paths->getOrElse(ShellJqStarts::SHIPPED) as $path) {
            $full = "{$root}/{$path}";
            $files = is_dir($full) ? $tree->textFilesUnder($full, ['*.sh']) : [$tree->textFile($full)];

            foreach (array_filter($files, $this->isChosen(...)) as $file) {
                self::addSettingTo($file);
            }
        }
    }

    /**
     * Whether the file is one to change: the tests of a domain are left, unless the arguments name what to change.
     */
    private function isChosen(TreeFile $file): bool
    {
        return $this->paths->isDefined() || ! str_contains($file->path, '/tests/');
    }

    /**
     * @param  TreeFile  $file
     * @return void
     */
    private static function addSettingTo(TreeFile $file): void
    {
        $code = $file->committedCode();

        foreach (array_reverse(ShellJqStarts::withoutSetting($code)) as $offset) {
            $code = substr_replace($code, ShellJqStarts::SETTING.' ', $offset, 0);
        }

        if ($code !== $file->committedCode()) {
            $file->rewriteText($code);
        }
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
                $script = 'tests/Fixtures/RefactorTools/JqHomeSetter/starts.sh';

                return [
                    new ToolFixtureCase(
                        'each start of jq gets the setting, and comments and quoted texts are left',
                        new JqHomeSetter(new Some([$script])),
                        [$script],
                    ),
                ];
            }
        };
    }
}
