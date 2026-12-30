<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Notes\Data\NoteReaderData;
use Domain\Notes\Resources\NoteResource;
use Domain\Notes\Tests\Support\SeedsNotes;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Proves which chat and people appear alongside a note.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(NoteReaderData::class)]
final class NoteReaderDataTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsNotes;

    public function test_the_note_of_an_agent_names_its_chat_and_who_it_is_shared_with(): void
    {
        $user = $this->actor();
        $accountId = $this->codexAccount('Agents');
        [$writer, $other] = [$this->agentOn($accountId), $this->agentOn($accountId)];

        $this->domain(InboxesApi::class)->createFor($user, 'Spring stock', [$user, $writer]);

        $note = $this->asActor($writer, fn (): NoteResource => $this->note($this->project()->id));

        $this->dispatch(new ShareRecordCommand("note:{$note->id}", Audience::ofActor($other->actorId)));

        $this->get("/notes/{$note->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('recordOwners.pills.0.value', 'Spring stock')
            ->where('recordOwners.pills.0.detail', $writer->name)
            ->has('recordOwners.pills.0.actions', 3)
            ->where('recordOwners.pills.1.title', 'Shared')
            ->where('recordOwners.pills.1.value', $other->name));
    }
}
