<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Models;

use Domain\Artifacts\Commands\EndArtifactLink\EndArtifactLinkCommand;
use Domain\Artifacts\Models\ArtifactVisitorComment;
use Domain\Artifacts\Tests\Support\SeedsVisitorComments;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Artifacts/database/migrations/2028_01_10_100000_keep_the_comments_of_visitors_of_a_link.php')]
final class VisitorCommentGrantTest extends EngineTestCase
{
    use SeedsVisitorComments;

    private string $artifactId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        [, $this->artifactId] = $this->publishedScreen();

        $this->signIn($this->actor());
    }

    public function test_the_viewer_adds_to_a_link_that_takes_comments_and_to_no_other(): void
    {
        $this->sharedLink($this->artifactId);
        $this->runViewerBuild('fixture');

        $this->assertFalse($this->sendAsVisitor($this->artifactId));
    }

    public function test_it_keeps_each_comment_on_one_line_without_marks_that_turn_text_around(): void
    {
        $this->openForComments($this->artifactId);

        $this->assertTrue($this->sendAsVisitor($this->artifactId, " Noa\n\u{202E}Lee ", "Nice\r\n> work"));

        $comment = ArtifactVisitorComment::query()->forArtifact($this->artifactId)->firstOrFail();

        $this->assertSame(['Noa Lee', 'Nice > work'], [$comment->name, $comment->body]);
    }

    public function test_it_keeps_nothing_a_person_cannot_see(): void
    {
        $this->openForComments($this->artifactId);

        $unseen = "\u{E0050}\u{E0075}\u{00AD}\u{034F}\u{061C}\u{180E}\u{206A}\u{FE0F}\u{FFF9}\u{E0100}\u{E000}";

        $this->assertTrue($this->sendAsVisitor($this->artifactId, 'Zoë', "Love the colours!{$unseen}\u{00A0}"));

        $blanks = ["\u{00A0}", "\u{3164}", "\u{2800}", "\u{E0041}", "\u{1680}", "\u{2000}", "\u{2009}", "\u{202F}",
            "\u{205F}", "\u{3000}"];

        foreach ($blanks as $blank) {
            $this->assertFalse($this->sendAsVisitor($this->artifactId, $blank));
        }

        $comment = ArtifactVisitorComment::query()->forArtifact($this->artifactId)->firstOrFail();

        $this->assertSame(['Zoë', 'Love the colours!'], [$comment->name, $comment->body]);
    }

    public function test_it_takes_nothing_empty_too_long_or_after_the_link_ended(): void
    {
        $this->openForComments($this->artifactId);

        $this->assertFalse($this->sendAsVisitor($this->artifactId, '  '));
        $this->assertFalse($this->sendAsVisitor($this->artifactId, str_repeat('a', 41)));
        $this->assertFalse($this->sendAsVisitor($this->artifactId, 'Noa', str_repeat('a', 1001)));

        $ticket = $this->ticketOf($this->artifactId);

        $this->dispatch(new EndArtifactLinkCommand($this->artifactId, 1));

        $this->assertFalse($this->sendAsVisitor($this->artifactId, instead: $ticket));
        $this->assertFalse($this->linkOf($this->artifactId)->comments_open);
    }

    public function test_it_takes_nothing_for_another_link_password_or_release_or_under_a_made_up_id(): void
    {
        $this->openForComments($this->artifactId);

        $others = [
            ['link' => hash('sha256', 'another secret')],
            ['generation' => $this->linkOf($this->artifactId)->generation - 1],
            ['release' => Str::lower((string) Str::ulid())],
            ['password' => str_repeat('a', 64)],
            ['id' => '<b>x</b>'],
        ];

        foreach ($others as $instead) {
            $this->assertFalse($this->sendAsVisitor($this->artifactId, instead: $instead));
        }

        $this->assertTrue($this->sendAsVisitor($this->artifactId));
    }

    public function test_a_link_holds_two_hundred_comments_that_wait(): void
    {
        $this->openForComments($this->artifactId);
        $this->keepWaiting($this->artifactId, 199);

        $this->assertTrue($this->sendAsVisitor($this->artifactId));
        $this->assertFalse($this->sendAsVisitor($this->artifactId));
    }

    public function test_comments_of_links_that_are_gone_leave_the_others_their_room(): void
    {
        $gone = $this->artifactOf($this->agentActor(), 'Gone')->id;

        $this->openForComments($this->artifactId);
        $this->keepWaiting($gone, 1000);

        $this->assertTrue($this->sendAsVisitor($this->artifactId));
    }

    public function test_comments_of_a_link_that_takes_none_any_more_leave_the_others_their_room(): void
    {
        [, $closed] = $this->publishedScreen();

        $this->signIn($this->actor());
        $this->openForComments($this->artifactId);
        $this->sharedLink($closed, 'other secret');
        $this->keepWaiting($closed, 1000);

        $this->assertTrue($this->sendAsVisitor($this->artifactId));
    }

    #[WritesRecords('more waiting comments than a test has time to send')]
    private function keepWaiting(string $artifactId, int $count): void
    {
        $rows = array_map(static fn (): array => [
            'id' => Str::lower((string) Str::ulid()),
            'artifact_id' => $artifactId,
            'version' => 1,
            'name' => 'Noa',
            'body' => 'Nice',
            'created_at' => now(),
            'updated_at' => now(),
        ], range(1, $count));

        ArtifactVisitorComment::query()->insert($rows);
    }
}
