<?php

declare(strict_types=1);

namespace Domain\Comments\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Comments\Models\Comment;
use Domain\Core\Agents\Contracts\AgentNotice;
use Illuminate\Support\Str;
use Override;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The line that notifies an agent of a comment: who wrote it, on what, and where it stands. It never holds the whole
 * talk.
 */
final class CommentNotice extends JournalDto implements AgentNotice
{
    /**
     * The most characters of the comment and of the words it is about.
     */
    private const int SHOWN_LENGTH = 200;

    private function __construct(
        #[Ulid]
        public readonly string $agentActorId,
        public readonly string $source,
        public readonly string $line,
    ) {}

    /**
     * The notice of the comment for the agent, with the name of who wrote it.
     */
    public static function of(string $agentActorId, Comment $comment, string $writerName): self
    {
        $source = RecordReference::of($comment)->toText();

        $line = __('comments.notice.written', [
            'name' => $writerName,
            'comment' => $source,
            'record' => $comment->record,
            'text' => self::shortened($comment->text),
        ]);

        $about = $comment->quote->map(static fn (string $quote): string => __('comments.notice.about', [
            'quote' => self::shortened($quote),
        ]));

        $parts = [$line, ...$about, __('comments.notice.answer')];

        return new self($agentActorId, $source, implode(' ', $parts));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorId(): string
    {
        return $this->agentActorId;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function source(): string
    {
        return $this->source;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function text(): string
    {
        return $this->line;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageInboxId(): Option
    {
        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageVersion(): Option
    {
        return None::create();
    }

    /**
     * The start of the text on one line.
     */
    private static function shortened(string $text): string
    {
        return Str::limit(Str::squish($text), self::SHOWN_LENGTH);
    }
}
