<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Http\Controllers\TakeFolderWorkController;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Support\FolderWorkQueue;
use Domain\Projects\Tests\Support\PostsWithFolderKey;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TakeFolderWorkController::class)]
final class TakeFolderWorkControllerTest extends EngineTestCase
{
    use PostsWithFolderKey;

    public function test_the_key_of_the_folder_itself_gets_no_work(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());
        $folderKey = $this->linkOf($project)->key()->get();

        $this->postWith($folderKey, '/folder-work/next')->assertUnauthorized();
        $this->postWith('', '/folder-work/next')->assertUnauthorized();
    }

    public function test_a_command_that_waits_is_given_once_with_its_input(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());
        $key = $this->agentsKeyOf($project);
        $digest = ProjectLink::digestOf($key);
        $queue = $this->app->make(FolderWorkQueue::class);

        $this->postWith($key, '/folder-work/next')->assertNoContent();

        $work = $queue->add($digest, '01JACTORAAAAAAAAAAAAAAAAAA', 'cat', new Some("two\nlines"));

        $this->postWith($key, '/folder-work/next')->assertExactJson([
            'id' => $work,
            'command' => 'cat',
            'installation' => $this->app->make(InstallationId::class)->value(),
            'input' => base64_encode("two\nlines"),
        ]);

        $this->postWith($key, '/folder-work/next')->assertNoContent();
    }
}
