<?php

declare(strict_types=1);

namespace Tests\Drivers\Codex;

use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\AppServerRequest;
use App\Drivers\Codex\DisposableDriver;
use App\Drivers\Codex\Effort;
use App\Drivers\Codex\ExecDriver;
use App\Drivers\Codex\Model;
use App\Drivers\Codex\RunSettings;
use App\Drivers\Codex\TerminalDriver;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Drivers\Contracts\LaunchableDriver;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\Some;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\EventRecorder;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDriver;

#[TestSubject(RunSettings::class)]
final class RunSettingsTest extends EngineTestCase
{
    /**
     * Every setting an agent can start with.
     */
    private const array SETTINGS = [
        'model_reasoning_summary' => 'detailed',
        'features.concurrent_reasoning_summaries' => false,
        'agents.enabled' => false,
        'features.plugins' => false,
        'features.remote_plugin' => false,
        'features.apps' => false,
        'features.sleep_tool' => false,
        'model_reasoning_effort' => 'high',
        'model_auto_compact_token_limit' => 120_000,
        'project_doc_max_bytes' => 0,
        'features.shell_tool' => false,
        'features.unified_exec' => false,
        'web_search' => 'disabled',
    ];

    public function test_a_start_that_names_nothing_leaves_codex_its_own_settings(): void
    {
        $start = new DriverStartOptions('01JACTORAAAAAAAAAAAAAAAAAA', Model::Luna, '/work', 'unused');

        $this->assertSame([
            'model_reasoning_summary' => 'detailed',
            'features.concurrent_reasoning_summaries' => false,
            'agents.enabled' => false,
            'features.plugins' => false,
            'features.remote_plugin' => false,
            'features.apps' => false,
            'features.sleep_tool' => false,
        ], RunSettings::ofStart($start)->values);
    }

    public function test_the_thread_of_the_app_server_opens_and_resumes_with_every_setting(): void
    {
        $opened = AppServerRequest::startThread($this->fullStart());
        $resumed = AppServerRequest::resumeThread('a-thread', $this->fullStart());

        $this->assertSame(self::SETTINGS, $opened['params']['config']);
        $this->assertSame(self::SETTINGS, $resumed['params']['config']);
    }

    public function test_a_file_holds_every_setting_as_codex_writes_it(): void
    {
        $this->assertSame(<<<'TOML'
            model_reasoning_summary = "detailed"
            features.concurrent_reasoning_summaries = false
            agents.enabled = false
            features.plugins = false
            features.remote_plugin = false
            features.apps = false
            features.sleep_tool = false
            model_reasoning_effort = "high"
            model_auto_compact_token_limit = 120000
            project_doc_max_bytes = 0
            features.shell_tool = false
            features.unified_exec = false
            web_search = "disabled"

            TOML, RunSettings::ofStart($this->fullStart())->toToml());
    }

    public function test_a_terminal_of_the_user_starts_codex_with_the_same_parts_off(): void
    {
        $settings = File::get(base_path('resources/terminal-drivers/codex/codex-config.toml'));

        $this->assertStringContainsString("[agents]\nenabled = false\n", $settings);
        $this->assertStringContainsString("plugins = false\nremote_plugin = false\napps = false\nsleep_tool = false\n", $settings);
    }

    /**
     * @param  class-string<LaunchableDriver>  $class
     * @param  string  $recording
     */
    #[TestWith([ExecDriver::class, 'codex-exec-effort'])]
    #[TestWith([TerminalDriver::class, 'codex-terminal-effort'])]
    #[TestWith([AppServerDriver::class, 'codex-app-server-effort'])]
    public function test_no_driver_starts_codex_with_the_option_it_drops(string $class, string $recording): void
    {
        $launcher = RecordedDriver::fromFile(base_path("tests/Recordings/Drivers/{$recording}.jsonl"));

        $driver = $class === TerminalDriver::class
            ? new TerminalDriver($launcher, $launcher->hookLog)
            : new $class($launcher);

        $driver->start($this->startOnEffort(), new EventRecorder())
            ->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $this->assertGivesNoOption($launcher->starts[0]->arguments);
    }

    public function test_a_reply_gets_its_settings_from_the_folder_codex_reads_them_in(): void
    {
        $driver = new DisposableDriver();
        $settings = $driver->settingsFiles(Effort::High)['config.toml'];

        $this->assertGivesNoOption($driver->command(Model::Luna, Effort::High, 'the instruction', '{}'));
        $this->assertSame('/etc/codex', $driver->settingsFolder());
        $this->assertStringContainsString('model_reasoning_effort = "high"', $settings);
        $this->assertStringContainsString('approval_policy = "never"', $settings);
        $this->assertStringContainsString('model_instructions_file = "/', $settings);
    }

    /**
     * Checks that no argument sets a setting by itself.
     *
     * @param  list<string>  $arguments
     */
    private function assertGivesNoOption(array $arguments): void
    {
        $this->assertSame([], preg_grep('/^(-c|--config)(=|$)/', $arguments));
    }

    /**
     * @return DriverStartOptions
     */
    private function startOnEffort(): DriverStartOptions
    {
        return new DriverStartOptions(
            '01JACTORAAAAAAAAAAAAAAAAAA',
            Model::Luna,
            'fake-cwd',
            'unused',
            new EnvironmentVariableBag()->with(DriverStartOptions::TOKEN_VARIABLE, 'fake-token'),
            effort: new Some(Effort::High),
        );
    }

    /**
     * A start that names everything the journal can set for an agent.
     */
    private function fullStart(): DriverStartOptions
    {
        $start = new DriverStartOptions(
            '01JACTORAAAAAAAAAAAAAAAAAA',
            Model::Luna,
            '/work',
            'unused',
            hasDriverTools: false,
            compactWindow: 120_000,
            effort: new Some(Effort::High),
            hasWebTools: false,
        );

        return $start->withInstructions('/srv/journal/instructions/01jactor');
    }
}
