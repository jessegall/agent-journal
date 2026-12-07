<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Records\Contracts\RecordRepository;
use App\Support\Data\RecordIdentity;
use App\Support\RecordReference;
use Domain\Comments\Commands\PostTextComment\PostTextCommentCommand;
use Domain\Comments\Exceptions\AnchorMismatch;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\Text\Dtos\TextRange;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestProjectFactory;

/**
 * A comment about a section of a document's text is posted once per submission key, so a retry returns the first
 * comment; a quote that is not the version's text is refused.
 */
#[TestsCommand(PostTextCommentCommand::class)]
final class PostTextCommentTest extends TestCase
{
    use CommitsHookRecords;

    private const string GOAL_COMMENT = 'About the goal.';

    private const array TABLES = [
        'documents',
        'document_revisions',
        'comments',
        'comment_anchors',
        'number_groups',
        'shell_receipts',
        'links',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        $this->journal->run(new CreateDocumentCommand('Design', 'What we build', <<<'TEXT'
        # Goal
        Ship the editor.

        ## Risks
        None.

        TEXT, TestProjectFactory::local()->id));
    }

    public function test_a_retry_with_the_same_key_returns_the_first_comment(): void
    {
        $submissionKey = (string) Str::uuid();
        $goal = TextRange::section('1', 1);
        $command = new PostTextCommentCommand(
            $this->document(),
            body: self::GOAL_COMMENT,
            range: $goal,
            submissionKey: $submissionKey,
        );

        $firstId = $this->journal->run($command)->get()->id;
        $retryId = $this->journal->run($command)->get()->id;

        $this->assertSame($firstId, $retryId);
        $this->assertSame(self::GOAL_COMMENT, Comment::query()->findOrFail($firstId)->body);
        $this->assertSame(1, Comment::query()->count());
    }

    public function test_a_quote_that_is_not_the_text_is_refused(): void
    {
        $submissionKey = (string) Str::uuid();
        $quote = $this->missingQuote();
        $command = new PostTextCommentCommand(
            $this->document(),
            body: 'About nothing.',
            range: $quote,
            submissionKey: $submissionKey,
        );

        $this->assertThrows(fn () => $this->journal->run($command), AnchorMismatch::class);
        $this->assertSame(0, Comment::query()->count());
    }

    private function missingQuote(): TextRange
    {
        return TextRange::quote('1', 2, 2, 'the plan', 5, 13);
    }

    private function document(): RecordIdentity
    {
        return $this->app->make(RecordRepository::class)->identify(RecordReference::of('doc', 1));
    }
}
