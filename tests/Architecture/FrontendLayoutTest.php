<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\FrontendImportValidator;

/**
 * The browser code of the shell, of every core module and of every domain follows one layout: shared
 * components in components/<component>/, a page's components in pages/<page>/ and the components only that page uses
 * in pages/<page>/partials/.
 */
final class FrontendLayoutTest extends TestCase
{
    public function test_a_stray_file_a_partial_of_another_page_and_a_component_of_one_page_are_caught(): void
    {
        $fixture = dirname(__DIR__).'/Fixtures/FrontendLayout';
        $validator = new FrontendImportValidator($fixture, []);
        $found = FrontendImportValidator::ofKind(
            $validator->validate(ArchitectureTester::findingsByFile($validator, [$fixture])),
            FrontendImportValidator::LAYOUT,
        );

        $files = array_column($found, 'file');
        sort($files);

        $this->assertSame(
            [
                'resources/js/components/lonely/Lonely.vue',
                'resources/js/library/OldButton.ts',
                'resources/js/loose/Stray.vue',
                'resources/js/pages/home/Home.vue',
            ],
            $files,
        );
    }

    public function test_every_vue_file_of_the_project_follows_the_layout(): void
    {
        $found = FrontendImportValidator::ofKind(
            ArchitectureTester::findingsOf(FrontendImportValidator::class),
            FrontendImportValidator::LAYOUT,
        );

        $this->assertNoResults(
            array_column($found, 'text'),
            ArchitectureTester::messageOf(FrontendImportValidator::class),
        );
    }
}
