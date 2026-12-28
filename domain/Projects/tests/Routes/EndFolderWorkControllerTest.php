<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Options\Some;
use Domain\Projects\Http\Controllers\EndFolderWorkController;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Support\FolderWorkQueue;
use Domain\Projects\Tests\Support\PostsWithFolderKey;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndFolderWorkController::class)]
final class EndFolderWorkControllerTest extends EngineTestCase
{
    use PostsWithFolderKey;

    public function test_a_command_ends_with_its_exit_code(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());
        $key = $this->agentsKeyOf($project);
        $digest = ProjectLink::digestOf($key);
        $queue = $this->app->make(FolderWorkQueue::class);

        $this->postWith($key, '/folder-work/next')->assertNoContent();

        $work = $queue->add($digest, '01JACTORAAAAAAAAAAAAAAAAAA', 'cat', new Some(''));

        $this->postWith($key, '/folder-work/next')->assertOk();
        $this->postWith($key, "/folder-work/{$work}/end", '{"exitCode":137}')->assertNoContent();

        $this->assertSame(137, $queue->find($digest, $work)->get()->exitCode->get());
    }

    public function test_the_key_of_the_folder_itself_ends_nothing(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());
        $folderKey = $this->linkOf($project)->key()->get();

        $address = '/folder-work/'.Str::ulid().'/end';

        $this->postWith($folderKey, $address, '{"exitCode":0}')->assertUnauthorized();
    }

    public function test_an_address_whose_work_is_no_ulid_ends_nothing(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());
        $folderKey = $this->agentsKeyOf($project);

        $address = '/folder-work/01JCOMMANDAAAAAAAAAAAAAAAA/end';

        $this->postWith($folderKey, $address, '{"exitCode":0}')->assertMethodNotAllowed();
    }
}
