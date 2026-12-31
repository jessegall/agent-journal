<?php

declare(strict_types=1);

namespace Tests\Engine\AffectedTests;

use Tests\Support\AffectedTests\FrontendModules;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An import and the file it leads to have the same name, however the import is written.
 */
#[TestSubject(FrontendModules::class)]
final class FrontendModulesTest extends EngineTestCase
{
    public function test_every_way_to_import_a_file_names_that_file(): void
    {
        $modules = FrontendModules::of(base_path());
        $from = 'domain/Chat/resources/js/pages/chat/Index.vue';

        $places = [
            '@shared/useDialog' => 'resources/js/shared/useDialog.ts',
            '@/shared/useDialog.ts' => 'resources/js/shared/useDialog.ts',
            '@domain/agents/work' => 'domain/Core/Agents/resources/js/work/index.ts',
            '../../openChat' => 'domain/Chat/resources/js/openChat.ts',
            './Row.vue?raw' => 'domain/Chat/resources/js/pages/chat/Row.vue',
        ];

        foreach ($places as $import => $file) {
            $this->assertContains($modules->namedBy($from, [$import])[0], FrontendModules::declaredBy($file), $import);
        }
    }

    public function test_a_package_is_no_file_of_the_project(): void
    {
        $this->assertSame([], FrontendModules::of(base_path())->namedBy('resources/js/app.ts', ['vue', '@inertiajs/vue3']));
    }
}
