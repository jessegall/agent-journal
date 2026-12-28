<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Migrations;

use Domain\Comments\Models\Comment;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Comments/database/migrations/2027_02_12_107800_delete_the_comments_on_records_that_are_gone.php')]
final class DeleteCommentsOfGoneRecordsMigrationTest extends EngineTestCase
{
    use CommentsOnBookmark;
    use SeedsInbox;

    #[WritesRecords('records that went without their comments, as they did before the upgrade')]
    public function test_an_upgrade_deletes_the_comments_on_gone_records_and_keeps_all_others(): void
    {
        $user = $this->actor();
        $goneBookmark = $this->bookmarkOf($user);
        $goneChatId = $this->openInbox('Talk', [$user])->id;
        $keptChatId = $this->openInbox('Work', [$user])->id;

        $this->commentOf($user, $goneBookmark);
        $this->commentOf($user, "inbox:{$goneChatId}");

        $keptIds = [
            $this->commentOf($user, $this->bookmarkOf($user))->id,
            $this->commentOf($user, "inbox:{$keptChatId}")->id,
        ];

        DB::table('fixture_bookmarks')->where('id', substr($goneBookmark, strlen('bookmark:')))->delete();
        DB::table('inboxes')->where('id', $goneChatId)->delete();

        $path = 'domain/Comments/database/migrations/2027_02_12_107800_delete_the_comments_on_records_that_are_gone.php';

        (require base_path($path))->up();

        $this->assertEqualsCanonicalizing($keptIds, Comment::query()->textsOf('id'));
    }
}
