<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Symfony\Component\Finder\Finder;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ScriptShapeScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

final class SharedScriptLogicTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/SharedScriptLogic';

    #[TimeLimit(seconds: 15, reason: 'It reads the executable blocks in frontend files that have changed.')]
    public function test_frontend_scripts_do_not_repeat_logic(): void
    {
        $domains = DomainFileReader::domainFolders('resources/js');

        $this->assertNoResults($this->sharedBlocks([resource_path('js'), ...$domains]));
    }

    public function test_matching_statement_shapes_are_found_after_identifiers_change(): void
    {
        $this->assertSame(
            [[self::FIXTURE.'/FirstPanel.vue:3', self::FIXTURE.'/SecondPanel.vue:3']],
            $this->sharedBlocks([base_path(self::FIXTURE)]),
        );
    }

    /**
     * @param  list<string>  $folders
     * @return list<list<string>>
     */
    private function sharedBlocks(array $folders): array
    {
        $files = Finder::create()->files()->in($folders)
            ->exclude(['generated', 'actions', 'routes', 'node_modules'])
            ->name(['*.vue', 'use*.ts'])
            ->notName(['*.test.ts', '*.d.ts'])
            ->sortByName();
        $paths = array_map(fn ($file) => $file->getPathname(), iterator_to_array($files, false));
        $byShape = [];

        foreach (ArchitectureTester::findingsByFile(ScriptShapeScan::make(), $paths) as $path => $blocks) {
            $relative = substr($path, strlen(base_path()) + 1);

            foreach ($blocks as $block) {
                $byShape[$block['shape']][$relative] ??= $relative.':'.$block['line'];
            }
        }

        return array_values(array_map(array_values(...), array_filter($byShape, fn (array $paths) => count($paths) > 1)));
    }
}
