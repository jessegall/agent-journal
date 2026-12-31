<?php

declare(strict_types=1);

namespace Domain\Code\Tests\Commands;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Actions\ReaderActionAddress;
use Domain\Chat\ChatDomain;
use Domain\Code\Commands\ChooseCodeChat\ChooseCodeChatCommand;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChooseCodeChatCommand::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChooseCodeChatCommandTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_each_person_keeps_their_own_choice_for_a_project_and_the_newest_one_counts(): void
    {
        $person = $this->actor();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')));
        $first = $this->openInbox('First', [$person]);
        $second = $this->openInbox('Second', [$person]);

        $this->choose($project->id, $first->id);
        $this->choose($project->id, $second->id);

        $this->assertChosenIn($project->id, $second->id);

        $other = $this->actor();
        $own = $this->openInbox('Own', [$other]);

        $this->assertChosenIn($project->id, null);
        $this->choose($project->id, $own->id);
        $this->assertChosenIn($project->id, $own->id);

        $this->actingAs($person);
        $this->current()->actAs($person);
        $this->assertChosenIn($project->id, $second->id);
    }

    public function test_a_chat_the_person_may_not_see_counts_as_not_chosen(): void
    {
        $owner = $this->actor();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')));
        $chat = $this->openInbox('Private', [$owner]);

        $this->actor();
        $this->choose($project->id, $chat->id);

        $this->assertChosenIn($project->id, null);
    }

    private function choose(string $projectId, string $inboxId): void
    {
        $address = ReaderActionAddress::of(ChooseCodeChatCommand::class, $projectId);

        $this->post($address, ['inbox' => $inboxId])->assertRedirect();
    }

    private function assertChosenIn(string $projectId, string|null $inboxId): void
    {
        $this->get("/projects/{$projectId}/code")->assertInertia(static fn (AssertableInertia $page) => $page
            ->where($inboxId === null ? 'chatPlace.chosen' : 'chatPlace.chosen.inboxId', $inboxId)
            ->etc());
    }
}
