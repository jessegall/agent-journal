<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Http;

use Domain\Terminals\Files\TerminalBundle;
use Domain\Terminals\Http\Extensions\TerminalWaitingStartsNews;
use Domain\Terminals\Support\FolderClientVersion;
use Domain\Terminals\Support\MachinePresence;
use Domain\Terminals\Support\OldFolderServices;
use Domain\Terminals\Support\TerminalSecret;
use Domain\Terminals\Tests\Concerns\TakesStarts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalWaitingStartsNews::class)]
final class TerminalWaitingStartsNewsTest extends EngineTestCase
{
    use TakesStarts;

    public function test_only_the_machine_of_the_last_run_is_told_of_a_waiting_start(): void
    {
        $this->waitingChat();

        $news = $this->app->make(TerminalWaitingStartsNews::class);

        $this->assertSame(['Journal-Waiting-Starts' => 'yes'], $news->headersFor($this->requestFrom(self::MARK), 'project'));
        $this->assertSame([], $news->headersFor($this->requestFrom('fedcba9876543210fedcba9876543210'), 'project'));
    }

    public function test_a_service_that_asks_says_its_machine_is_there(): void
    {
        $presence = $this->app->make(MachinePresence::class);
        $digest = TerminalSecret::digestOf(self::MARK);

        $this->assertFalse($presence->isHere($digest));

        $this->app->make(TerminalWaitingStartsNews::class)->headersFor($this->requestFrom(self::MARK), 'project');

        $this->assertTrue($presence->isHere($digest));
    }

    public function test_a_service_that_names_no_machine_is_noted_as_old_until_it_names_one(): void
    {
        $news = $this->app->make(TerminalWaitingStartsNews::class);
        $services = $this->app->make(OldFolderServices::class);

        $news->headersFor(Request::create('/folder-work/next', 'POST'), 'project');

        $this->assertTrue($services->runsFor('project'));

        $news->headersFor($this->requestFrom(self::MARK), 'project');

        $this->assertFalse($services->runsFor('project'));
    }

    public function test_a_service_whose_copy_of_the_scripts_is_not_the_current_one_is_noted_as_old(): void
    {
        $request = $this->requestFrom(self::MARK);

        $request->headers->set('Journal-Folder-Client', str_repeat('0', 64));

        $this->app->make(TerminalWaitingStartsNews::class)->headersFor($request, 'project');

        $this->assertTrue($this->app->make(OldFolderServices::class)->runsFor('project'));
    }

    public function test_the_copy_is_named_by_the_digest_a_service_makes_of_every_file_in_it(): void
    {
        $copy = sys_get_temp_dir().'/folder-client-'.Str::random(8);
        $files = $this->app->make(TerminalBundle::class)->contents();

        foreach ([...$files, 'repository' => ''] as $path => $contents) {
            File::ensureDirectoryExists(dirname("{$copy}/{$path}"));
            File::put("{$copy}/{$path}", $contents);
        }

        $script = '. "$1/lib/digest.sh" && print_client_digest "$1"';
        $result = Process::run(['sh', '-c', $script, 'sh', $copy]);

        File::deleteDirectory($copy);

        $this->assertArrayHasKey('lib/run-driver.sh', $files);
        $this->assertSame($this->app->make(FolderClientVersion::class)->current(), trim($result->output()));
    }

    /**
     * A request of a program on the machine of the mark.
     */
    private function requestFrom(string $mark): Request
    {
        $request = Request::create('/folder-work/next', 'POST');

        $request->headers->set('Journal-Machine-Mark', $mark);
        $request->headers->set('Journal-Folder-Client', $this->app->make(FolderClientVersion::class)->current());

        return $request;
    }
}
