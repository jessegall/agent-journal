<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Options\Some;
use Domain\Projects\Http\Controllers\KeepFolderWorkOutputController;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Support\FolderWorkQueue;
use Domain\Projects\Tests\Support\PostsWithFolderKey;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(KeepFolderWorkOutputController::class)]
final class KeepFolderWorkOutputControllerTest extends EngineTestCase
{
    use PostsWithFolderKey;

    public function test_the_output_is_kept_and_a_stopped_command_is_told_to_end(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());
        $key = $this->agentsKeyOf($project);
        $digest = ProjectLink::digestOf($key);
        $queue = $this->app->make(FolderWorkQueue::class);

        $this->postWith($key, '/folder-work/next')->assertNoContent();

        $work = $queue->add($digest, '01JACTORAAAAAAAAAAAAAAAAAA', 'cat', new Some(''));

        $this->postWith($key, '/folder-work/next')->assertOk();
        $this->postWith($key, "/folder-work/{$work}/output", 'printed')->assertNoContent();

        $queue->stop($digest, $work);

        $this->postWith($key, "/folder-work/{$work}/output", 'printed more')->assertGone();

        $this->assertSame('printed more', $queue->outputOf($work)->get());
    }

    public function test_the_key_of_the_folder_itself_keeps_nothing(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());
        $folderKey = $this->linkOf($project)->key()->get();

        $address = '/folder-work/'.Str::ulid().'/output';

        $this->postWith($folderKey, $address, 'printed')->assertUnauthorized();
    }
}
