<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the chat's agent is writing: the texts of its reply that changed, or all of them, each at its place in the chat,
 * and the line it thinks about when that is what it does now.
 */
#[TypeScript]
final class ChatAgentTextData extends JournalData
{
    /**
     * @param  string  $runId
     * @param  string  $actorId  the agent that writes
     * @param  int  $position  the place of the last words in the run, from one
     * @param  string  $beganAt  where the text in hand stands among the entries of the chat, which sorts as theirs do
     * @param  Option<string>  $thought
     * @param  bool  $isWhole  whether it holds all the agent wrote that stands in no message yet
     * @param  list<ChatWrittenReplyData>  $replies
     */
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        public readonly string $actorId,
        public readonly int $position,
        public readonly string $beganAt,
        public readonly Option $thought,
        public readonly bool $isWhole,
        #[DataCollectionOf(ChatWrittenReplyData::class)]
        public readonly array $replies,
    ) {}

    /**
     * All of it as far as it is written.
     */
    public static function fromWrittenText(WrittenTextData $written): self
    {
        return self::showing($written, isWhole: true, replies: array_map(ChatWrittenReplyData::after(?), $written->replies));
    }

    /**
     * What the last words changed since the page showed the text before them.
     *
     * @param  WrittenTextData  $written
     * @param  Option<WrittenTextData>  $before
     * @return self
     */
    public static function after(WrittenTextData $written, Option $before): self
    {
        $replies = [];

        foreach ($written->inHand()->replies as $reply) {
            $shown = $before
                ->map(static fn (WrittenTextData $text): array => $text->blocksOf($reply->beganAt))
                ->getOrElse([]);

            $replies[] = ChatWrittenReplyData::after($reply, $shown);
        }

        return self::showing($written, isWhole: false, replies: $replies);
    }

    /**
     * These replies of what is written.
     *
     * @param  WrittenTextData  $written
     * @param  bool  $isWhole
     * @param  list<ChatWrittenReplyData>  $replies
     * @return self
     */
    private static function showing(WrittenTextData $written, bool $isWhole, array $replies): self
    {
        return new self(
            $written->runId,
            $written->actorId,
            $written->position,
            $written->beganAt,
            $written->thought(),
            $isWhole,
            $replies,
        );
    }
}
