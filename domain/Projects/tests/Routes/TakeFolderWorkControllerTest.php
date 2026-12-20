<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Options\Some;
use Domain\Projects\Http\Controllers\TakeFolderWorkController;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Support\FolderWorkQueue;
use Domain\Projects\Tests\Support\AllowsFolderAgents;
use Illuminate\Testing\TestResponse;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

/**
 * What the machine of a linked folder asks and reports, with which key.
 */
#[Tests(TakeFolderWorkController::class)]
final class TakeFolderWorkControllerTest extends EngineTestCase
{
    use AllowsFolderAgents;

    public function test_the_folder_key_gives_the_key_of_the_agents_and_ends_it(): void
    {
        [$project, $code] = $this->waitingProjectWithoutFolder($this->actor());

        $this->sendReport($project, $code);

        $folderKey = $this->linkOf($project)->key()->get();
        $allowed = $this->postWith($folderKey, '/projects/link/agents');

        $agentsKey = $this->agentsKeyOf($project);

        $allowed->assertOk()->assertContent("key={$agentsKey}\n");

        $this->postWith($agentsKey, '/folder-work/next')->assertNoContent();

        $this->postWith($folderKey, '/projects/link/agents/end')->assertNoContent();
        $this->postWith($agentsKey, '/folder-work/next')->assertUnauthorized();
    }

    public function test_the_key_of_the_folder_itself_gets_no_work(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());
        $folderKey = $this->linkOf($project)->key()->get();

        $this->postWith($folderKey, '/folder-work/next')->assertUnauthorized();
        $this->postWith('', '/folder-work/next')->assertUnauthorized();
        $this->postWith($this->agentsKeyOf($project), '/projects/link/agents')->assertUnauthorized();
    }

    public function test_a_command_is_taken_reported_stopped_and_ended(): void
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
            'input' => base64_encode("two\nlines"),
        ]);

        $this->postWith($key, "/folder-work/{$work}/output", 'printed')->assertNoContent();

        $queue->stop($digest, $work);

        $this->postWith($key, "/folder-work/{$work}/output", 'printed more')->assertGone();
        $this->postWith($key, "/folder-work/{$work}/end", '{"exitCode":137}')->assertNoContent();

        $this->assertSame('printed more', $queue->outputOf($work)->get());
        $this->assertSame(137, $queue->find($digest, $work)->get()->exitCode->get());
    }

    /**
     * Posts the text with the key as the bearer value, as the machine does.
     */
    private function postWith(string $key, string $path, string $body = ''): TestResponse
    {
        $this->withExceptionHandling();

        return $this->call('POST', $path, server: [
            'HTTP_AUTHORIZATION' => "Bearer {$key}",
            'CONTENT_TYPE' => str_ends_with($path, '/end') ? 'application/json' : 'application/octet-stream',
        ], content: $body);
    }
}
