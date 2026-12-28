<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\RecordReference;
use Domain\Comments\Data\CommentPanelData;
use Domain\Comments\Enums\CommentDelivery;
use Domain\Comments\Support\CommentPanelBuilder;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(CommentPanelBuilder::class)]
final class CommentPanelBuilderTest extends EngineTestCase
{
    use CommentsOnBookmark;
    use CountsDatabaseQueries;

    #[TestWith(['agents'])]
    #[TestWith(['actors'])]
    public function test_the_agents_told_of_the_comments_are_read_at_once_however_many_talks_there_are(
        string $table,
    ): void {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $record = $this->bookmarkOf($agent);

        $this->commentOf($user, $record);

        $ofOneTalk = $this->queriesOn($table, fn (): CommentPanelData => $this->panelOf($record));

        $this->commentOf($user, $record, 'A second talk.');
        $this->commentOf($user, $record, 'A third talk.');

        $ofThreeTalks = $this->queriesOn($table, fn (): CommentPanelData => $this->panelOf($record));

        $this->assertSameSize($ofOneTalk, $ofThreeTalks);

        $name = $this->app->make(ActorNameReader::class)->nameOf($agent->actorId());
        $comments = $this->panelOf($record)->comments;

        $this->assertCount(3, $comments);

        foreach ($comments as $comment) {
            $delivery = $comment->delivery->get();

            $this->assertSame([CommentDelivery::Delivered, $name], [$delivery->state, $delivery->agentName]);
        }
    }

    public function test_a_comment_comes_with_its_markdown_drawn_and_nothing_unsafe_in_it(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $record = $this->bookmarkOf($this->agentActor());

        $this->commentOf($user, $record, '**Done:** <script>alert(1)</script>');

        $html = $this->panelOf($record)->comments[0]->html;

        $this->assertStringContainsString('<strong>Done:</strong>', $html);
        $this->assertStringNotContainsString('<script', $html);
    }

    /**
     * The comments of the record as its page shows them to the signed-in actor.
     */
    private function panelOf(string $record): CommentPanelData
    {
        return $this->app->make(CommentPanelBuilder::class)->panelOf(RecordReference::fromText($record));
    }
}
