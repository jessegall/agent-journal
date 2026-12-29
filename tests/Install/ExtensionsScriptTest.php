<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Filesystem\Filesystem;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * extensions.sh run for real in the folder of a journal, against a docker that answers from recordings.
 */
#[TestSubject('extensions.sh')]
final class ExtensionsScriptTest extends EngineTestCase
{
    private RecordedDocker|null $docker = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker?->stop();

        parent::tearDown();
    }

    public function test_it_lists_what_is_installed_and_what_is_off(): void
    {
        $this->journal('acme/goals');

        $run = $this->extensions('list');

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString('acme/box-labels', $run->output);
        $this->assertStringContainsString('acme/goals', $run->output);
    }

    public function test_off_and_on_write_the_setting_and_start_the_services_anew(): void
    {
        $this->journal();

        $this->assertTrue($this->extensions('off', 'acme/box-labels')->hasSucceeded());
        $this->assertSame('acme/box-labels', $this->setting());

        $this->assertTrue($this->extensions('on', 'acme/box-labels')->hasSucceeded());
        $this->assertSame('', $this->setting());

        $this->assertSame(['compose up -d', 'compose up -d'], $this->composeStarts());
    }

    public function test_off_without_a_name_switches_off_all_and_on_one_leaves_the_others_off(): void
    {
        $this->journal();

        $run = $this->extensions('off');

        $this->assertSame('all', $this->setting());
        $this->assertStringContainsString('passwords and keys', $run->output);

        $this->extensions('on', 'acme/box-labels');

        $this->assertSame('acme/goals', $this->setting());
    }

    public function test_a_name_that_is_not_installed_changes_nothing_and_starts_nothing(): void
    {
        $this->journal();

        foreach (['acme/nothing', '../update.sh', '-rf', 'acme/goals; reboot'] as $name) {
            foreach (['off', 'on', 'remove'] as $action) {
                $this->assertFalse($this->extensions($action, $name)->hasSucceeded());
            }
        }

        $this->assertSame('', $this->setting());
        $this->assertSame([], $this->composeStarts());
    }

    /**
     * A folder of a journal with the extensions installed, and a docker that starts services.
     */
    private function journal(string $second = 'acme/goals'): void
    {
        $this->docker = RecordedDocker::fromFiles([]);

        $this->docker->respond(['compose', 'up', '-d']);

        $folder = $this->folder();
        $files = new Filesystem();
        $root = dirname(__DIR__, 2);

        foreach ([
            'extensions.sh',
            'scripts/lib',
            'resources/terminal/lib/texts.sh',
            'resources/terminal/texts.tsv',
        ] as $path) {
            $files->ensureDirectoryExists(dirname("{$folder}/{$path}"));

            $files->isDirectory("{$root}/{$path}")
                ? $files->copyDirectory("{$root}/{$path}", "{$folder}/{$path}")
                : $files->copy("{$root}/{$path}", "{$folder}/{$path}");
        }

        $files->put("{$folder}/.env", "APP_PORT=54700\n");
        $files->put("{$folder}/compose.yaml", "services:\n");

        $files->ensureDirectoryExists("{$folder}/extensions");

        $files->put("{$folder}/extensions/installed.json", json_encode([
            'extensions' => [['package' => 'acme/box-labels'], ['package' => $second]],
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * @return ShellRun
     */
    private function extensions(string ...$arguments): ShellRun
    {
        $command = implode(' ', array_map(escapeshellarg(...), $arguments));
        $runner = $this->folder().'/run.sh';

        file_put_contents($runner, 'exec sh '.escapeshellarg($this->folder().'/extensions.sh')." {$command}\n");

        return $this->docker()->run($runner);
    }

    /**
     * @return string
     */
    private function setting(): string
    {
        $settings = (string) file_get_contents($this->folder().'/.env');

        preg_match('/^JOURNAL_EXTENSIONS_OFF=(.*)$/m', $settings, $found);

        return $found[1] ?? '';
    }

    /**
     * @return list<string>
     */
    private function composeStarts(): array
    {
        return array_values(array_filter(
            $this->docker()->calls(),
            static fn (string $call): bool => str_starts_with($call, 'compose up'),
        ));
    }

    /**
     * @return RecordedDocker
     */
    private function docker(): RecordedDocker
    {
        return $this->docker ?? throw new \LogicException('The journal is not made.');
    }

    /**
     * @return string
     */
    private function folder(): string
    {
        return $this->docker()->home.'/journal';
    }
}
