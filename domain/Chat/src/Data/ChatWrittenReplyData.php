<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\TextBlockData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A text the chat's agent is writing, from the first block that changed on, at the place its message will have.
 */
#[TypeScript]
final class ChatWrittenReplyData extends JournalData
{
    /**
     * @param  string  $position  its place among the entries of the chat, which sorts as theirs do
     * @param  int  $from  the place of the first of these blocks in the text, from zero
     * @param  list<TextBlockData>  $blocks
     */
    public function __construct(
        public readonly string $position,
        public readonly int $from,
        #[DataCollectionOf(TextBlockData::class)]
        public readonly array $blocks,
    ) {}

    /**
     * What changed in the text since the page showed these blocks of it.
     *
     * @param  WrittenReplyData  $reply
     * @param  list<TextBlockData>  $shown
     * @return self
     */
    public static function after(WrittenReplyData $reply, array $shown = []): self
    {
        $blocks = $reply->blocks();
        $from = 0;

        while (isset($shown[$from], $blocks[$from]) && $shown[$from]->toArray() === $blocks[$from]->toArray()) {
            $from++;
        }

        return new self($reply->beganAt, $from, array_slice($blocks, $from));
    }
}
