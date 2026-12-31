<?php

declare(strict_types=1);

namespace Domain\Code\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Code\Commands\ReopenCodeComment\ReopenCodeCommentCommand;
use Domain\Code\Commands\ResolveCodeComment\ResolveCodeCommentCommand;
use Domain\Code\Models\CodeComment;
use Domain\Code\Tests\Support\SeedsCodeComments;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReopenCodeCommentCommand::class)]
final class ReopenCodeCommentCommandTest extends EngineTestCase
{
    use SeedsCodeComments;
    use SeedsInbox;

    public function test_a_person_puts_the_mark_back(): void
    {
        $person = $this->actor();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')));
        $chat = $this->openInbox('Shop', [$person]);
        $comment = $this->commentOn($project->id, $chat->id, 'a.ts', 3, 'Round this.');

        $this->post(ReaderActionAddress::of(ResolveCodeCommentCommand::class, $comment->id))->assertRedirect();

        $this->post(ReaderActionAddress::of(ReopenCodeCommentCommand::class, $comment->id))->assertRedirect();

        $kept = CodeComment::query()->findOrFail($comment->id);

        $this->assertSame(false, $kept->is_resolved);
    }
}
