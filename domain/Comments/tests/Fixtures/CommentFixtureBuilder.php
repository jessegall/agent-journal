<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Fixtures;

use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Comments\Commands\PostComment\PostCommentCommand;
use Domain\Comments\Dtos\Support\CommentPosition;
use Domain\Comments\Enums\TextAnchorType;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\Text\Dtos\TextRange;
use Illuminate\Support\Str;
use PHPUnit\Framework\Assert;
use Tests\Support\Seeding\FixtureAliasRegistry;
use Tests\Support\Seeding\TestJournal;

/**
 * Comments named users and agents post on records through the Comments commands, kept by the id each command answered
 * with under the names a test gives them, and asserted with their full target and anchor.
 */
final class CommentFixtureBuilder
{
    private readonly FixtureAliasRegistry $aliases;

    public function __construct(private readonly TestJournal $journal)
    {
        $this->aliases = new FixtureAliasRegistry('CommentFixtures');
    }

    public function recordComment(string $name, RecordIdentity $target, string $author, string $body): self
    {
        $this->aliases->claim($name);
        $id = $this->journal->runAs(
$author,
 new PostCommentCommand($target, CommentPosition::wholeRecord(), $body, (string) Str::uuid()),
)->get()->id;
        $this->aliases->rememberResult($name, $id, Comment::class);

        return $this;
    }

    public function textComment(
        string $name,
        RecordIdentity $target,
        string $author,
        string $body,
        TextRange $range,
    ): self {
        $this->aliases->claim($name);
        $id = $this->journal->runAs(
            $author,
            new PostCommentCommand($target, CommentPosition::inText($range), $body, (string) Str::uuid()),
        )->get()->id;
        $this->aliases->rememberResult($name, $id, Comment::class);

        return $this;
    }

    public function commentCalled(string $name): Comment
    {
        return $this->aliases->model(Comment::class, $name);
    }

    /**
     * The comment sits on the target, anchored so in that version, over these lines.
     *
     * @param  array{int, int}  $lines
     */
    public function assertAnchor(
        string $name,
        RecordIdentity $target,
        TextAnchorType $anchorType,
        string $version,
        array $lines,
    ): self {
        $comment = $this->commentCalled($name);
        $anchor = $comment->anchor()->firstOrFail();

        Assert::assertSame(
            [$target->type, $target->id, $anchorType->value, $version, $lines],
            [
                $comment->target_type,
                $comment->target_id,
                $anchor->anchor_type,
                $anchor->version_id,
                [$anchor->first_line, $anchor->last_line],
            ],
            "The comment {$name} is anchored otherwise.",
        );

        return $this;
    }

    /**
     * The comment is about the whole record: it has no anchor row.
     */
    public function assertNoAnchor(string $name): self
    {
        $condition = $this->commentCalled($name)->anchor()->exists();
        Assert::assertFalse(
            $condition,
            "The comment {$name} has an anchor.",
        );

        return $this;
    }

    /**
     * The comment holds this body and was written by the named user or agent.
     */
    public function assertComment(string $name, string $author, string $body): self
    {
        $comment = $this->commentCalled($name);
        $writer = $this->journal->actorCalled($author);

        Assert::assertSame(
            [$writer->type, $writer->id, $body],
            [$comment->author_type, $comment->author_id, $comment->body],
        );

        return $this;
    }

    public function assertCount(RecordIdentity $target, int $count): self
    {
        $comments = Comment::query()->where('target_type', $target->type)->where('target_id', $target->id)->count();

        Assert::assertSame($count, $comments, "{$target->reference()} holds another number of comments.");

        return $this;
    }
}
