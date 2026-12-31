<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use Domain\Terminals\Support\WantedStarts;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use Symfony\Component\Yaml\Yaml;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WantedStarts::class)]
final class WantedStartsTest extends EngineTestCase
{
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
