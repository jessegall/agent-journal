<?php

declare(strict_types=1);

namespace Domain\Code\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Code\Commands\ResolveCodeComment\ResolveCodeCommentCommand;
use Domain\Code\Models\CodeComment;
use Domain\Code\Tests\Support\SeedsCodeComments;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ResolveCodeCommentCommand::class)]
final class ResolveCodeCommentCommandTest extends EngineTestCase
{
    use SeedsCodeComments;
    use SeedsInbox;

    public function test_a_person_takes_the_mark_off(): void
    {
        $person = $this->actor();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')));
        $chat = $this->openInbox('Shop', [$person]);
        $comment = $this->commentOn($project->id, $chat->id, 'a.ts', 3, 'Round this.');

        $this->post(ReaderActionAddress::of(ResolveCodeCommentCommand::class, $comment->id))->assertRedirect();

        $kept = CodeComment::query()->findOrFail($comment->id);

        $this->assertSame(true, $kept->is_resolved);
    }
}
