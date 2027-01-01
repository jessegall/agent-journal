<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Updates;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\HeldServiceList;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Writes the list of what only an update that holds requests can replace, as it is now. Run it when a version is sent
 * out, and at no other time.
 */
final class HeldServiceLister extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * @param  Option<string>  $folder  the folder that holds the compose file and the list; none for the project's
     */
    public function __construct(private readonly Option $folder = new None()) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->writeList(...)];
    }

    /**
     * Writes the digest of each held service and file of the folder.
     */
    private function writeList(CodebaseTree $tree): void
    {
        $folder = $this->folder->getOrElse(dirname(__DIR__, 5));
        $read = static fn (string $path): string => $tree->textFile("{$folder}/{$path}")->committedCode();
        $list = $tree->textFile("{$folder}/".HeldServiceList::PATH);
        $written = HeldServiceList::textOf(HeldServiceList::digestsOf($read('compose.yaml'), $read));

        if ($written !== $list->committedCode()) {
            $list->rewriteText($written);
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
                $folder = 'tests/Fixtures/RefactorTools/HeldServiceLister';
                $inputs = ['compose.yaml', ...HeldServiceList::FILES, HeldServiceList::PATH];

                return [
                    new ToolFixtureCase(
                        'the list gets the digest of each held service and file, and loses its reasons',
                        new HeldServiceLister(new Some(base_path($folder))),
                        array_map(static fn (string $input): string => "{$folder}/{$input}", $inputs),
                    ),
                ];
            }
        };
    }
}
