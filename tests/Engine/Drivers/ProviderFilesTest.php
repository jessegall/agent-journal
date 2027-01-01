<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\ProviderFiles;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProviderFiles::class)]
final class ProviderFilesTest extends EngineTestCase
{
    #[DataProvider('providers')]
    public function test_every_script_the_image_gets_is_copied_back_over_what_is_built_on_it(string $provider): void
    {
        $files = $this->app->make(AccountProviderRegistry::class)->of($provider)->files();
        $restored = $files->sealPaths()->restored;

        $recipes = file_get_contents(app_path('Drivers/resources/Dockerfile'))
            .file_get_contents(app_path('Drivers/'.ucfirst($provider).'/resources/Dockerfile'));

        preg_match_all('#^COPY \S+ (/usr/local/bin/journal-[\w-]+)$#m', $recipes, $found);

        $this->assertNotEmpty($found[1]);
        $this->assertSame([], array_values(array_diff($found[1], $restored)));
    }

    #[DataProvider('providers')]
    public function test_the_programs_the_hooks_run_on_are_covered_in_every_folder_of_the_system(string $provider): void
    {
        $paths = $this->app->make(AccountProviderRegistry::class)->of($provider)->files()->sealPaths();

        $this->assertContains('/usr/sbin', $paths->folders);
        $this->assertContains('/usr/sbin/curl', $paths->watched);
        $this->assertContains('/usr/bin/socat', $paths->restored);
    }

    public function test_the_runtime_codex_runs_on_is_copied_back(): void
    {
        $paths = $this->app->make(AccountProviderRegistry::class)->of('codex')->files()->sealPaths();

        $this->assertContains('/usr/local/bin/node', $paths->restored);
    }

    /**
     * The drivers with an image.
     *
     * @return array<string, array{string}>
     */
    public static function providers(): array
    {
        return [
            'Claude' => ['claude'],
            'Codex' => ['codex'],
        ];
    }
}
