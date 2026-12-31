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

    public function test_the_server_runs_the_php_that_holds_the_repairs(): void
    {
        $dockerfile = File::get(base_path('.docker/app/Dockerfile'));
        $repairs = File::glob(base_path('.docker/app/php-repairs/*.patch'));

        $this->assertNotEmpty($repairs);
        $this->assertStringContainsString('COPY .docker/app/php-repairs/ /repairs/', $dockerfile);

        $this->assertMatchesRegularExpression(
            '~^FROM frankenphp AS php\s+COPY --from=php-library /out/libphp\.so /usr/local/lib/libphp\.so$~m',
            $dockerfile,
        );
    }

    public function test_the_images_take_a_package_from_the_folder_of_packages(): void
    {
        $vendor = $this->stages()['vendor'];

        $this->assertStringContainsString("COPY packages/ ./packages/\n", $vendor);
        $this->assertStringContainsString('COMPOSER_MIRROR_PATH_REPOS=1', $vendor);
        $this->assertContains('!packages', file(base_path('.dockerignore'), FILE_IGNORE_NEW_LINES));
        $this->assertFileExists(base_path('packages/.gitkeep'));
    }

    public function test_the_credential_service_holds_no_extension(): void
    {
        $credentials = $this->stages()['credentials'];

        $this->assertStringContainsString('COPY --from=vendor /app/vendor ./vendor', $credentials);
        $this->assertStringContainsString('--exclude=extensions', $credentials);
        $this->assertStringNotContainsString('extended-vendor', $credentials);
    }

    public function test_the_app_and_its_console_hold_the_packages_with_the_extensions(): void
    {
        foreach (['app', 'console'] as $stage) {
            $this->assertStringContainsString('COPY --from=extended-vendor /app/vendor', $this->stages()[$stage], $stage);
        }
    }

    public function test_the_code_of_an_extension_runs_only_without_a_network_and_never_in_the_app_stage(): void
    {
        $dockerfile = File::get(base_path('.docker/app/Dockerfile'));
        $structures = preg_grep('/artisan data:cache-structures/', explode("\n", $dockerfile));

        $this->assertCount(2, $structures);

        foreach ($structures as $step) {
            $this->assertStringStartsWith('RUN --network=none JOURNAL_EXTENSIONS_OFF=all ', $step);
        }

        $this->assertStringContainsString('RUN --network=none sh .docker/app/write-extension-types.sh', $dockerfile);
        $this->assertStringContainsString('RUN --network=none WAYFINDER_GENERATED=1 npm run build:frontend', $dockerfile);
        $this->assertStringNotContainsString('extended-vendor', $this->stages()['fonts']);
    }

    public function test_a_stage_copies_only_from_a_stage_that_stands_above_it(): void
    {
        $above = [];

        foreach ($this->stages() as $name => $body) {
            preg_match_all('~(?:^FROM |COPY --from=)([a-z][a-z-]*)(?=\s)~m', $body, $found);

            $named = array_intersect($found[1], array_keys($this->stages()));

            $this->assertSame([], array_values(array_diff($named, $above)), "The stage {$name} copies from below it.");

            $above[] = $name;
        }
    }

    public function test_the_stages_of_the_extensions_get_no_key_of_github(): void
    {
        foreach (['extended-vendor', 'extension-types'] as $stage) {
            $this->assertStringNotContainsString('github_key', $this->stages()[$stage], $stage);
            $this->assertStringNotContainsString('composer', $this->stages()[$stage], $stage);
        }
    }

    public function test_an_image_the_journal_builds_itself_needs_no_buildkit(): void
    {
        $recipes = Finder::create()->files()->name('Dockerfile')->in([base_path('app'), base_path('domain')]);

        $this->assertNotEmpty(iterator_to_array($recipes));

        foreach ($recipes as $recipe) {
            $this->assertStringNotContainsString('RUN --mount', $recipe->getContents(), $recipe->getPathname());
        }
    }

    /**
     * Each named stage of the Dockerfile of the journal with its lines, from its FROM to the next one.
     *
     * @return array<string, string>
     */
    private function stages(): array
    {
        $stages = [];
        $dockerfile = File::get(base_path('.docker/app/Dockerfile'));

        foreach (preg_split('~^(?=FROM )~m', $dockerfile) ?: [] as $block) {
            if (preg_match('~^FROM \S+ AS ([a-z-]+)~', $block, $named) === 1) {
                $stages[$named[1]] = $block;
            }
        }

        return $stages;
    }
}
