<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Artifacts\Commands\ApproveDesignSystemRules\ApproveDesignSystemRulesCommand;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Commands\RestoreArtifactVersion\RestoreArtifactVersionCommand;
use Domain\Artifacts\Data\ApproveRulesData;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Jobs\MakeStillScreens;
use Domain\Artifacts\Mcp\Tools\CreateArtifactTool;
use Domain\Artifacts\Mcp\Tools\PublishArtifactTool;
use Domain\Artifacts\Mcp\Tools\ReadArtifactTool;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Tests\Support\SeedsDesignSystems;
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
    use SeedsAccounts;
    use SeedsDesignSystems;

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

    public function test_a_named_screen_is_marked_until_a_publish_leaves_it_out(): void
    {
        [$agent, $id] = $this->agentWithArtifact();

        $this->fakeStillContainer();

        $files = [$this->index('home', 'cart'), $this->screen('<h1>Orders</h1>')];

        $files[] = [
            'path' => 'screens/cart.html',
            'text' => '<h1>Cart</h1>',
        ];

        $this->publishThrough($agent, $id, 0, $files, ['inProgress' => ['cart']])->assertHasNoErrors();

        $marked = Artifact::query()->findOrFail($id);

        $this->assertSame($agent->actorId(), $marked->workerOn('cart')->get());
        $this->assertTrue($marked->workerOn('home')->isEmpty());

        $this->publishThrough($agent, $id, 1, [$this->screen('<h1>Done</h1>')])->assertHasNoErrors();

        $this->assertTrue(Artifact::query()->findOrFail($id)->worker()->isEmpty());
    }

    public function test_the_star_marks_every_screen_and_a_name_the_artifact_lacks_is_refused(): void
    {
        [$agent, $id] = $this->agentWithArtifact();

        $this->fakeStillContainer();

        $files = [$this->index('home'), $this->screen('<h1>Orders</h1>')];

        $this->publishThrough($agent, $id, 0, $files, ['inProgress' => ['cart']])->assertHasErrors([
            __('artifacts.refused.marked_no_screen', ['screen' => 'cart', 'screens' => 'home']),
        ]);

        $this->publishThrough($agent, $id, 0, $files, ['inProgress' => ['*']])->assertHasNoErrors();

        $this->assertTrue(Artifact::query()->findOrFail($id)->workerOn('home')->isDefined());
    }

    public function test_only_the_words_that_change_are_sent_and_the_other_files_stay(): void
    {
        [$agent, $id] = $this->agentWithArtifact();

        $this->publish($agent, $id, 0, [$this->index('home'), $this->screen('<h1>Orders</h1>')]);

        $this->publishThrough($agent, $id, 1, [[
            'path' => 'screens/home.html',
            'edits' => [[
                'old' => 'Orders',
                'new' => 'Deliveries',
            ]],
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
     * @param  string  $text
     * @return array{path: string, text: string}
     */
    private function screen(string $text): array
    {
        return [
            'path' => 'screens/home.html',
            'text' => $text,
        ];
    }

    /**
     * Calls the tool as the actor.
     *
     * @param  Actor  $actor
     * @param  string  $id
     * @param  int  $basedOn
     * @param  list<array<string, mixed>>  $files
     * @param  array<string, string>  $with
     * @return TestResponse
     */
    private function publishThrough(
        Actor $actor,
        string $id,
        int $basedOn,
        array $files,
        array $with = [],
    ): TestResponse {
        return $this->asActor($actor, fn (): TestResponse => JournalServer::tool(PublishArtifactTool::class, [
            'artifact' => $id,
            'basedOn' => $basedOn,
            'change' => 'Changed the screens.',
            'files' => $files,
            ...$with,
        ]));
    }

    public function test_a_next_version_is_drawn_with_another_chosen_system_and_the_earlier_one_keeps_its_own(): void
    {
        [$owner, $agent, $first, $second] = $this->twoSystems();
        $id = $this->designOf($agent);

        $this->publishThrough($agent, $id, 0, [$this->index('home'), $this->screen('<h1>Orders</h1>')])
            ->assertHasNoErrors();

        $this->chooseForJournal($owner, $second);

        $this->publishThrough($agent, $id, 1, [], ['system' => $second])
            ->assertHasNoErrors()
            ->assertSee(['"designSystem":{', $second, '#aa0000']);

        $artifact = Artifact::query()->findOrFail($id);

        $this->assertSame("{$first}@1", $artifact->versionNumbered(1)->get()->systemTie()->get());
        $this->assertSame("{$second}@1", $artifact->versionNumbered(2)->get()->systemTie()->get());
        $this->assertStringContainsString('--blue:#2f6cc9', $this->screenHtml($artifact, 1));
        $this->assertStringContainsString('--blue:#aa0000', $this->screenHtml($artifact, 2));

        $this->asActor($agent, static fn () => JournalServer::tool(ReadArtifactTool::class, ['artifact' => $id]))
            ->assertSee('"designSystem":{"id":"'.$second.'","version":1');
    }

    public function test_none_draws_without_a_system_and_bringing_a_version_back_brings_its_system_back(): void
    {
        [, $agent, $first] = $this->twoSystems();
        $artifactId = $this->designOf($agent);

        $this->publishThrough($agent, $artifactId, 0, [$this->index('home'), $this->screen('<h1>Orders</h1>')]);

        $this->publishThrough($agent, $artifactId, 1, [], ['system' => 'none'])
            ->assertHasNoErrors()
            ->assertSee(__('artifacts.prompts.system.none'));

        $artifact = Artifact::query()->findOrFail($artifactId);

        $this->assertTrue($artifact->systemTie()->isEmpty());
        $this->assertTrue($artifact->versionNumbered(2)->get()->systemTie()->isEmpty());
        $this->assertStringNotContainsString('--blue', $this->screenHtml($artifact, 2));

        $this->asActor($agent, fn () => $this->dispatch(new RestoreArtifactVersionCommand($artifactId, 1, 2)));

        $artifact = Artifact::query()->findOrFail($artifactId);

        $this->assertSame("{$first}@1", $artifact->systemTie()->get());
        $this->assertSame("{$first}@1", $artifact->versionNumbered(3)->get()->systemTie()->get());
    }

    public function test_a_system_nobody_chose_is_refused_and_nothing_changes(): void
    {
        [, $agent, $first, $unchosen] = $this->twoSystems();
        $id = $this->designOf($agent);

        $this->publishThrough($agent, $id, 0, [$this->index('home'), $this->screen('<h1>Orders</h1>')]);

        $this->publishThrough($agent, $id, 1, [], ['system' => $unchosen])
            ->assertHasErrors([__('artifacts.refused.system_not_chosen')]);

        $artifact = Artifact::query()->findOrFail($id);

        $this->assertSame(1, $artifact->version);
        $this->assertSame("{$first}@1", $artifact->systemTie()->get());
    }

    public function test_a_design_system_is_drawn_with_no_system(): void
    {
        [$owner, , $first] = $this->twoSystems();

        $this->publishThrough($owner, $first, 1, [], ['system' => 'none'])
            ->assertHasErrors([__('artifacts.refused.system_takes_none')]);
    }

    /**
     * A person, an agent and two systems, the first chosen for the journal and approved, the second nowhere yet.
     *
     * @return array{Actor, Actor, string, string}
     */
    private function twoSystems(): array
    {
        $owner = $this->actingOwner();
        $agent = $this->agentActor();
        $first = $this->systemOf($owner);

        $tokens = ['color' => ['tokens' => [[
            'name' => 'blue',
            'value' => '#aa0000',
        ]]]];

        $second = $this->systemOf($owner, ['tokens.json' => json_encode($tokens, JSON_THROW_ON_ERROR)]);

        $this->chooseForJournal($owner, $first);

        return [$owner, $agent, $first, $second];
    }

    /**
     * Chooses the system for the journal and says yes to its rules, as the person.
     */
    private function chooseForJournal(Actor $person, string $systemId): void
    {
        $this->asActor($person, function () use ($systemId): void {
            $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($systemId)));
            $this->dispatch(new ApproveDesignSystemRulesCommand($systemId, ApproveRulesData::new(1)));
        });
    }

    /**
     * The id of a design the agent makes, with the system that counts.
     */
    private function designOf(Actor $agent): string
    {
        $this->asActor($agent, static fn () => JournalServer::tool(CreateArtifactTool::class, [
            'type' => 'design',
            'title' => 'Shop',
        ]))->assertHasNoErrors();

        return Artifact::query()->where('type', ArtifactType::Design)->sole()->id;
    }

    /**
     * The finished screen of the version, as its file holds it.
     */
    private function screenHtml(Artifact $artifact, int $version): string
    {
        $screen = ArtifactScreen::query()->forVersion($artifact->versionNumbered($version)->get()->id)->firstOrFail();
        $digest = $screen->file_digest->get();

        return (string) Storage::disk('artifacts')->get(substr($digest, 0, 2).'/'.$digest);
    }
}
