<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserPermissions;
use App\Engine\Options\Some;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Search;
use App\Models\User;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Commands\AcceptIntegrationProposal\AcceptIntegrationProposalCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Enums\IntegrationReach;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Domain\JournalLinks\Models\RemoteMember;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Illuminate\Contracts\Auth\Access\Gate;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UserPermissions::class)]
final class UserPermissionsTest extends EngineTestCase
{
    use SeedsArtifacts;
    use SeedsProposals;

    public function test_a_user_opens_and_finds_what_another_user_made(): void
    {
        $first = $this->actor();
        $chat = $this->openInbox('Heron talk', [$first]);
        $artifact = $this->artifactOf($first, 'Heron screens');
        $question = $this->dispatch(new CreateQuestionCommand(
            CreateQuestionData::new(title: 'Heron database?', context: 'Which one.'),
        ));
        $memory = $this->dispatch(new CreateMemoryCommand(
            CreateMemoryData::new(text: 'Heron tests only.', weight: 9),
        ));

        $second = $this->signIn($this->newActor());

        foreach ([
            route('chats.show', $chat->id),
            route('artifacts.show', $artifact->id),
            route('questions.show', $question->id),
            route('memories.show', $memory->id),
        ] as $address) {
            $this->get($address)->assertOk();
        }

        $found = $this->foundBy($second, 'Heron');

        $this->assertContains("artifact:{$artifact->id}", $found);
        $this->assertContains("question:{$question->id}", $found);
        $this->assertContains("memory:{$memory->id}", $found);
        $this->assertContains("inbox:{$chat->id}", $found);
        $this->assertNotContains($artifact->id, $this->idsVisibleTo($second));

        $this->post(route('chats.messages.store', $chat->id), ['body' => 'Hello'])->assertSessionHasNoErrors();

        $this->assertSame(['Hello'], Inbox::query()->findOrFail($chat->id)->messages()->pluck('body')->all());
    }

    public function test_an_owner_approves_a_proposal_made_in_the_chat_of_another_user(): void
    {
        $owner = $this->actingOwner();
        $proposal = $this->proposal();
        $address = route('integrations.proposals.show', $proposal->id);

        $this->signIn($owner);

        $this->get($address)->assertOk();
        $this->post(route('integrations.proposals.review', $proposal->id))->assertSessionHasNoErrors();

        $draft = ServiceDraftData::ofProposal($proposal);
        $service = $draft->withSignIn($draft->reading->signIns[0]->key, $this->weatherSignIn())
            ->toService('Weather', ActionChoiceData::from(['isAll' => true]), IntegrationReach::AllChats->inboxOf(
                $this->chatId,
            ));

        $this->dispatch(new AcceptIntegrationProposalCommand($proposal->id, $service));

        $this->assertSame($owner->actorId(), IntegrationAccount::query()->sole()->owner_actor_id);
    }

    public function test_an_agent_an_outsider_and_the_management_of_users_stay_as_they_were(): void
    {
        $first = $this->actingOwner();
        $artifact = Artifact::query()->findOrFail($this->artifactOf($first, 'Heron screens')->id);
        $second = $this->newActor();
        $agent = $this->agentActor();
        $outsider = new RemoteMember();
        $outsider->actor_id = '01JABCDEFGHJKMNPQRSTVWXYZ0';

        $this->assertTrue($this->gate($second)->allows('view', $artifact));
        $this->assertFalse($this->gate($agent)->allows('view', $artifact));
        $this->assertFalse($this->gate($outsider)->allows('view', $artifact));
        $this->assertFalse($this->gate($second)->allows('update', $first));
        $this->assertFalse($this->gate($second)->allows('create', User::class));
        $this->assertNotContains("artifact:{$artifact->id}", $this->foundBy($agent, 'Heron'));
    }

    /**
     * Has the user sign in and act from here on.
     */
    private function signIn(Actor $user): Actor
    {
        $this->actingAs($user);
        $this->current()->actAs($user);

        return $user;
    }

    /**
     * What the policies answer the actor.
     */
    private function gate(Actor $actor): Gate
    {
        return $this->app->make(Gate::class)->forUser($actor);
    }

    /**
     * The records the search finds for the viewer, as text.
     *
     * @param  Actor  $viewer
     * @param  string  $words
     * @return list<string>
     */
    private function foundBy(Actor $viewer, string $words): array
    {
        $hits = $this->app->make(Search::class)->find(new SearchQuery($words, 50, viewer: new Some($viewer)));

        return array_map(static fn ($hit): string => $hit->record->toText(), $hits);
    }
}
