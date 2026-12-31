<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Drivers\DriverWorkSignals;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Terminals\Commands\RecordTerminalMachine\RecordTerminalMachineCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\WantedStarts;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use Symfony\Component\Yaml\Yaml;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WantedStarts::class)]
final class WantedStartsTest extends EngineTestCase
{
    use StartsTerminalChats;

    private string $folder;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/wanted-starts-'.Str::random(8);
        config(['journal.updates.folder' => $this->folder]);
        $this->app->forgetInstance(WantedStarts::class);
    }

    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_a_start_wanted_changes_the_signal_of_a_waiter_on_the_machine_at_once(): void
    {
        $signals = sys_get_temp_dir().'/wanted-signals-'.Str::random(8);
        config(['journal.driver_work_signals' => $signals]);
        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($signals));

        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->sole();
        $this->dispatch(new RecordTerminalMachineCommand($chat->id, 'mac'));

        $name = DriverRun::query()->findOrFail($run->id)->workSignal();
        $before = $this->app->make(DriverWorkSignals::class)->offerTo($run->id, $name)->get();

        $this->app->make(WantedStarts::class)->note('another', now()->getTimestamp());

        $this->assertSame($before, $this->app->make(DriverWorkSignals::class)->offerTo($run->id, $name)->get());

        $this->app->make(WantedStarts::class)->note('mac', now()->getTimestamp());

        $this->assertNotSame($before, $this->app->make(DriverWorkSignals::class)->offerTo($run->id, $name)->get());
    }

    public function test_each_start_noted_for_a_machine_has_a_number_of_its_own(): void
    {
        $wanted = $this->app->make(WantedStarts::class);

        $wanted->note('mac', now()->getTimestamp());
        $first = $wanted->notedAt('mac');

        $this->travel(1)->second();
        $wanted->note('mac', now()->getTimestamp());

        $this->assertNotSame($first, $wanted->notedAt('mac'));
    }

    public function test_a_worker_that_may_not_write_the_signal_still_notes_the_wish(): void
    {
        $wanted = $this->app->make(WantedStarts::class);

        $wanted->note('mac', now()->getTimestamp());

        $this->assertTrue($wanted->waitOn('mac'));
        $this->assertDirectoryDoesNotExist($this->folder);
    }

    public function test_every_service_that_runs_jobs_may_leave_the_signal(): void
    {
        $services = Yaml::parseFile(base_path('compose.yaml'), Yaml::PARSE_CUSTOM_TAGS)['services'];
        $mount = './storage/installation/requests:/app/storage/installation/requests';

        foreach (['queue', 'turns', 'background', 'long', 'images', 'copies', 'checks', 'signins'] as $service) {
            $this->assertContains($mount, $services[$service]['volumes'], $service);
        }

        $helpers = File::get(base_path('installer/helm/journal/templates/_helpers.tpl'));
        $worker = Str::between($helpers, 'define "journal.worker"', '{{- if eq .name "background" }}
    - {name: installation-data');

        $this->assertStringContainsString('subPath: requests, mountPath: /app/storage/installation/requests', $worker);
    }

    public function test_the_web_server_leaves_the_signal_for_the_service_of_the_machine(): void
    {
        File::ensureDirectoryExists("{$this->folder}/requests");

        $wanted = $this->app->make(WantedStarts::class);

        $wanted->note('mac', 5);

        $this->assertSame('5', File::get("{$this->folder}/requests/starts-wanted/mac"));

        $wanted->forget('mac');

        $this->assertFalse($wanted->waitOn('mac'));
        $this->assertFileDoesNotExist("{$this->folder}/requests/starts-wanted/mac");
    }
}
