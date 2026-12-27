<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\Finder;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('.docker/app/Dockerfile')]
final class ImageSourcesTest extends EngineTestCase
{
    public function test_every_file_the_vite_config_imports_from_the_project_reaches_the_image_build(): void
    {
        preg_match_all("~from\s+['\"]\./([\w.-]+?)(?:\.ts)?['\"]~", File::get(base_path('vite.config.ts')), $imports);
        $allowed = array_map(
            static fn (string $line): string => substr($line, 1),
            preg_grep('~^!~', file(base_path('.dockerignore'), FILE_IGNORE_NEW_LINES)) ?: [],
        );

        $missing = array_diff(['vite.config.ts', ...array_map(static fn (string $name): string => "{$name}.ts", $imports[1])], $allowed);

        $this->assertNotEmpty($imports[1]);
        $this->assertSame([], array_values($missing), 'Add these to .dockerignore with a leading !');
    }

    public function test_an_image_the_journal_builds_itself_needs_no_buildkit(): void
    {
        $recipes = Finder::create()->files()->name('Dockerfile')->in([base_path('app'), base_path('domain')]);

        $this->assertNotEmpty(iterator_to_array($recipes));

        foreach ($recipes as $recipe) {
            $this->assertStringNotContainsString('RUN --mount', $recipe->getContents(), $recipe->getPathname());
        }
    }
}
