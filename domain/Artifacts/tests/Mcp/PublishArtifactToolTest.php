<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Artifacts\Jobs\MakeStillScreens;
use Domain\Artifacts\Mcp\Tools\PublishArtifactTool;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Server\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PublishArtifactTool::class)]
final class PublishArtifactToolTest extends EngineTestCase
{
    use PublishesArtifacts;
    use SeedsAccounts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_whole_files_make_a_version_without_waiting_for_a_container(): void
    {
        [$agent, $id] = $this->agentWithArtifact();
        $this->fakeStillContainer();
        Queue::fake([MakeStillScreens::class]);

        $this->publishThrough($agent, $id, 0, [$this->index('home'), $this->screen('<h1>Orders</h1>')])
            ->assertHasNoErrors()
            ->assertSee(['"version":1', __('artifacts.prompts.published.screens_follow')]);

        $this->assertSame([], $this->containers);
        $this->assertSame('<h1>Orders</h1>', $this->contentsOf($id, 1)['screens/home.html']);
        Queue::assertPushed(MakeStillScreens::class);
    }

    public function test_only_the_words_that_change_are_sent_and_the_other_files_stay(): void
    {
        [$agent, $id] = $this->agentWithArtifact();
        $this->publish($agent, $id, 0, [$this->index('home'), $this->screen('<h1>Orders</h1>')]);

        $this->publishThrough($agent, $id, 1, [[
            'path' => 'screens/home.html',
            'edits' => [['old' => 'Orders', 'new' => 'Deliveries']],
        ]])->assertHasNoErrors()->assertSee('"version":2');

        $contents = $this->contentsOf($id, 2);

        $this->assertSame('<h1>Deliveries</h1>', $contents['screens/home.html']);
        $this->assertArrayHasKey('artifact.json', $contents);
    }

    public function test_the_second_on_one_version_is_told_who_was_first_and_which_files_changed(): void
    {
        [$agent, $id] = $this->agentWithArtifact();
        $this->publish($agent, $id, 0, [$this->index('home'), $this->screen('<h1>Orders</h1>')]);
        $this->publishThrough($agent, $id, 1, [$this->screen('<h1>First</h1>')])->assertHasNoErrors();

        $this->publishThrough($agent, $id, 1, [$this->screen('<h1>Second</h1>')])
            ->assertHasErrors([$agent->name(), 'screens/home.html']);

        $this->assertSame(2, Artifact::query()->findOrFail($id)->version);
    }

    public function test_one_who_may_not_change_it_is_answered_as_when_it_is_not_there(): void
    {
        [, $id] = $this->agentWithArtifact();
        $other = $this->agentActor();
        $unavailable = __('core.policy.unavailable');

        $this->publishThrough($other, $id, 0, [$this->index('home'), $this->screen('<h1>Mine</h1>')])
            ->assertHasErrors([$unavailable]);
        $this->publishThrough($other, 'nothing', 0, [])->assertHasErrors([$unavailable]);

        $this->assertSame(0, Artifact::query()->findOrFail($id)->version);
    }

    /**
     * An agent of the signed-in user and the id of an artifact of it.
     *
     * @return array{Actor, string}
     */
    private function agentWithArtifact(): array
    {
        $this->actor();
        $agent = $this->agentActor();

        return [$agent, $this->artifactOf($agent)->id];
    }

    /**
     * @return array{path: string, text: string}
     */
    private function screen(string $text): array
    {
        return ['path' => 'screens/home.html', 'text' => $text];
    }

    /**
     * Calls the tool as the actor.
     *
     * @param  Actor  $actor
     * @param  string  $id
     * @param  int  $basedOn
     * @param  list<array<string, mixed>>  $files
     * @return TestResponse
     */
    private function publishThrough(Actor $actor, string $id, int $basedOn, array $files): TestResponse
    {
        return $this->asActor($actor, fn (): TestResponse => JournalServer::tool(PublishArtifactTool::class, [
            'artifact' => $id,
            'basedOn' => $basedOn,
            'change' => 'Changed the screens.',
            'files' => $files,
        ]));
    }
}
