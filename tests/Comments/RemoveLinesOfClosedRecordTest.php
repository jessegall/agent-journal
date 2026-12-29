<?php

declare(strict_types=1);

namespace Tests\Comments;

use App\Engine\Records\RecordReference;
use Domain\Artifacts\Commands\DeleteArtifact\DeleteArtifactCommand;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Chat\Commands\MarkAndDockRecord\MarkAndDockRecordCommand;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Listeners\RemoveLinesOfClosedRecord;
use Domain\Comments\Models\Comment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoveLinesOfClosedRecord::class)]
final class RemoveLinesOfClosedRecordTest extends EngineTestCase
{
    use SeedsArtifacts;
    use SeedsDockItems;

    #[WritesRecords('more comments and chat marks than commands make in one test')]
    public function test_every_comment_and_line_of_a_heavily_commented_artifact_goes_and_other_lines_stay(): void
    {
        $chatId = $this->workingChat();
        $otherChatId = $this->workingChat();
        $actor = $this->actor();
        $artifactId = $this->artifactOf($actor)->id;
        $record = "artifact:{$artifactId}";
        $data = CreateCommentData::new('Too wide.', $record);
        $commentId = $this->dispatch(new CreateCommentCommand($data))->id;
        $kept = RecordReference::fromText($this->bookmarkRecord());
        $this->dispatch(new MarkAndDockRecordCommand($chatId, new ImmediateDockable($kept, isWaiting: true)));
        $this->seedCommentsWithLines($commentId, $chatId, $otherChatId, $kept);

        $this->dispatch(new DeleteArtifactCommand($artifactId));

        $this->assertSame([], Comment::query()->textsOf('id'));
        $this->assertSame([$kept->toText()], DB::table('chat_marks')->where('type', 'record')->pluck('subject')->all());
    }

    /**
     * Copies of the comment as answers to it, each with a line in one of the two chats.
     */
    #[WritesRecords('More comments and lines than a test has time to make.')]
    private function seedCommentsWithLines(
        string $commentId,
        string $chatId,
        string $otherChatId,
        RecordReference $kept,
    ): void {
        $comment = (array) DB::table('comments')->where('id', $commentId)->first();
        $line = (array) ChatMark::query()->inInbox($chatId)->forRecord($kept)->toBase()->first();
        $comments = [];
        $lines = [];

        foreach (range(1, 501) as $offset) {
            $id = strtolower((string) Str::ulid());
            $comments[] = array_replace($comment, [
                'id' => $id,
                'number' => $comment['number'] + $offset,
                'parent_comment_id' => $commentId,
            ]);
            $lines[] = array_replace($line, [
                'id' => strtolower((string) Str::ulid()),
                'inbox_id' => $offset % 2 === 0 ? $chatId : $otherChatId,
                'subject' => "comment:{$id}",
            ]);
        }

        DB::table('comments')->insert($comments);
        DB::table('chat_marks')->insert($lines);
    }
}
