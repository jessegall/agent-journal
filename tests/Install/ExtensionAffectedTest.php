<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\AffectedTests\ExtensionAffected;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The quick check of an extension takes its changes from the extension's own Git and runs only what is near them.
 */
#[TestSubject(ExtensionAffected::class)]
final class ExtensionAffectedTest extends EngineTestCase
{
    #[TimeLimit(seconds: 90, reason: 'It runs the quick check twice, with the package’s tests and its types.')]
    public function test_a_change_runs_the_tests_nearest_it_and_reads_only_the_package(): void
    {
        $folder = $this->madeUpPackage(sys_get_temp_dir().'/shelf-watch-'.Str::random(8), [
            'src/Support/Shelf.php' => $this->supportClass('Shelf'),
            'src/Support/Label.php' => $this->supportClass('Label'),
            'tests/ShelfTest.php' => $this->packageTest('Shelf'),
            'tests/LabelTest.php' => $this->packageTest('Label'),
        ]);

        $this->commit($folder);

        $this->assertStringContainsString('Nothing changed in journal/shelf-watch', $this->check($folder)->output());

        File::append("{$folder}/src/Support/Shelf.php", "\n// Changed.\n");

        $check = $this->check($folder);
        $output = $check->output();

        $this->assertTrue($check->successful(), $output."\n".$check->errorOutput());
        $this->assertStringContainsString('Changed files in journal/shelf-watch: 1.', $output);
        $this->assertStringContainsString('Tests nearest the change: 1,', $output);
        $this->assertStringContainsString('ring 1: tests/ShelfTest.php', $output);
        $this->assertStringNotContainsString('tests/LabelTest.php', $output);
        $this->assertStringContainsString('PHP tests · Passed', $output);
        // The five PHP files of the package and none of the journal; its tests, the layout and the types each one program.
        $this->assertStringContainsString('Work: 5 files read', $output);
        $this->assertStringContainsString('3 programs started', $output);
    }

    #[TimeLimit(seconds: 60, reason: 'It starts the checker, which boots the app.')]
    public function test_a_package_without_git_says_what_is_missing(): void
    {
        $folder = $this->madeUpPackage(sys_get_temp_dir().'/shelf-watch-'.Str::random(8), []);

        $check = $this->check($folder);

        $this->assertStringContainsString('has no Git', $check->errorOutput());
        $this->assertSame(2, $check->exitCode());
    }

    #[TimeLimit(seconds: 90, reason: 'It runs the quick check on a copy of the example of two domains.')]
    public function test_an_extension_of_two_domains_runs_the_tests_of_the_changed_domain(): void
    {
        $folder = storage_path('framework/testing/test-library-'.Str::random(8));

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));
        File::copyDirectory(base_path('tests/Fixtures/Packages/test-library'), $folder);
        $this->commit($folder);
        File::append("{$folder}/domain/Loans/src/Support/LoanGoalSource.php", "\n// Changed.\n");

        $check = $this->check((string) realpath($folder));
        $output = $check->output();

        $this->assertStringContainsString('domain/Loans/tests/Support/LoanGoalSourceTest.php', $output, $check->errorOutput());
        $this->assertStringContainsString('PHP tests · Passed', $output, $check->errorOutput());
    }

    #[TimeLimit(seconds: 120, reason: 'It runs the journal’s screen test of a replaced component and the screen types.')]
    public function test_a_replaced_screen_runs_the_journal_tests_of_it_against_the_replacement(): void
    {
        $types = resource_path('js/generated/types/shelfwatch');

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($types));

        $folder = $this->madeUpPackage(storage_path('framework/testing/shelf-watch-'.Str::random(8)), []);

        $this->commit($folder);
        File::ensureDirectoryExists("{$folder}/replaces/resources/js/components/display");
        File::put("{$folder}/replaces/resources/js/components/display/CountBadge.vue", <<<'VUE'
            <script setup lang="ts">
            defineProps<{ count: number; max?: number }>();
            </script>

            <template>
                <span>replaced</span>
            </template>
            VUE);

        $check = $this->check($folder);
        $output = $check->output();

        $this->assertStringContainsString("journal's screen test: resources/js/components/display/CountBadge.test.ts", $output, $check->errorOutput());
        $this->assertStringContainsString('Frontend tests · Failed', $output, $check->errorOutput());
    }

    /**
     * The quick check of the package in the folder, with one architecture rule to keep it short.
     */
    private function check(string $folder): ProcessResult
    {
        return Process::timeout(110)->path(base_path())->run([
            PHP_BINARY,
            'tests/bin/extension.php',
            'test',
            $folder,
            '--affected',
            '--rule=FileFunctionValidator',
        ]);
    }

    /**
     * Puts the folder under a Git of its own with all its files committed.
     */
    private function commit(string $folder): void
    {
        foreach ([['init', '-q'], ['add', '.'], ['commit', '-q', '-m', 'Start']] as $arguments) {
            Process::path($folder)->run(['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.test', ...$arguments])->throw();
        }
    }

    /**
     * An extension with one domain and these files in the folder.
     *
     * @param  string  $folder
     * @param  array<string, string>  $files
     * @return string
     */
    private function madeUpPackage(string $folder, array $files): string
    {
        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        $files['composer.json'] = json_encode([
            'name' => 'journal/shelf-watch',
            'autoload' => ['psr-4' => ['Domain\\ShelfWatch\\' => 'src/']],
        ], JSON_THROW_ON_ERROR);
        $files['src/ShelfWatchDomain.php'] = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Domain\ShelfWatch;

            /**
             * Watches shelves.
             */
            final class ShelfWatchDomain {}

            PHP;

        foreach ($files as $name => $code) {
            File::ensureDirectoryExists(dirname("{$folder}/{$name}"));
            File::put("{$folder}/{$name}", $code);
        }

        return (string) realpath($folder);
    }

    /**
     * A class of the package that answers its own name.
     */
    private function supportClass(string $name): string
    {
        return <<<PHP
            <?php

            declare(strict_types=1);

            namespace Domain\\ShelfWatch\\Support;

            /**
             * Gives its name.
             */
            final class {$name}
            {
                /**
                 * The name of it.
                 */
                public function name(): string
                {
                    return '{$name}';
                }
            }

            PHP;
    }

    /**
     * The test of a class of the package.
     */
    private function packageTest(string $name): string
    {
        return <<<PHP
            <?php

            declare(strict_types=1);

            namespace Domain\\ShelfWatch\\Tests;

            use Domain\\ShelfWatch\\Support\\{$name};
            use Tests\\Support\\Attributes\\TestSubject;
            use Tests\\Support\\EngineTestCase;

            #[TestSubject({$name}::class)]
            final class {$name}Test extends EngineTestCase
            {
                public function test_it_gives_its_name(): void
                {
                    \$this->assertSame('{$name}', (new {$name}())->name());
                }
            }

            PHP;
    }
}
