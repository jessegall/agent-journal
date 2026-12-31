<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Actions\ReaderActionAddress;
use Domain\Chat\ChatDomain;
use Domain\Code\CodeDomain;
use Domain\Code\Commands\ChooseCodeChat\ChooseCodeChatCommand;
use Domain\Code\Commands\CommentOnCode\CommentOnCodeCommand;
use Domain\Code\Models\CodeComment;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\JournalLinks\Http\Extensions\SharedEditorChats;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SharedEditorChats::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[RequiresOptionalDomain(CodeDomain::class)]
final class SharedEditorChatsTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsJournalLinks;

    public function test_a_chat_that_becomes_shared_is_withheld_and_counts_as_not_chosen(): void
    {
        $person = $this->actor();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')));
        $chat = $this->openInbox('Shop', [$person]);
        $address = ReaderActionAddress::of(ChooseCodeChatCommand::class, $project->id);

        $this->post($address, ['inbox' => $chat->id])->assertRedirect();
        $this->shareChat($person, $chat);

        $this->get("/projects/{$project->id}/code")->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('chatPlace.chosen', null)
            ->where('chatPlace.sharedIds', [$chat->id])
            ->etc());
    }

    public function test_choosing_a_shared_chat_or_sending_lines_to_it_is_refused(): void
    {
        $person = $this->actor();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')));
        $chat = $this->openInbox('Shop', [$person]);

        $this->shareChat($person, $chat);

        $chooseAddress = ReaderActionAddress::of(ChooseCodeChatCommand::class, $project->id);
        $sendAddress = ReaderActionAddress::of(CommentOnCodeCommand::class, $project->id);

        $this->withExceptionHandling()
            ->post($chooseAddress, ['inbox' => $chat->id])
            ->assertInvalid('inbox');

        $this->post($sendAddress, [
            'inbox' => $chat->id,
            'block' => 'lines',
            'text' => 'Round this.',
            'path' => 'a.ts',
            'firstLine' => 1,
            'code' => 'one',
            'isQuestion' => 0,
        ])->assertInvalid('inbox');

        $this->assertSame(0, CodeComment::query()->inProject($project->id)->atPath('a.ts')->count());
    }
}
