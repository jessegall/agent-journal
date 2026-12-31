<?php

declare(strict_types=1);

namespace Domain\Code\Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Code\Support\ChatWrittenPlaces;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatWrittenPlaces::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatWrittenPlacesTest extends EngineTestCase
{
    use SeedsCodeComments;
    use SeedsInbox;

    public function test_a_chat_draws_the_line_that_names_the_code_as_a_link_that_opens_it(): void
    {
        $person = $this->actor();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')));
        $chat = $this->openInbox('Shop', [$person]);

        $this->commentOn($project->id, $chat->id, 'src/Book.php', 27, 'Why 300?');

        $href = "/projects/{$project->id}/code/src/Book.php#L27";

        $this->get("/chats/{$chat->id}")->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('entries.items.0.places.0.line', 'src/Book.php, line 27, in your project folder')
            ->where('entries.items.0.places.0.href', $href)
            ->where('entries.items.0.text', static fn (string $text): bool => ! str_contains($text, '/code/'))
            ->etc());
    }
}
