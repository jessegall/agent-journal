<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Sessions\Dto\TurnTextPiece;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the chat's agent is writing: a text of its turn as far as it got, or the next words of it.
 */
#[TypeScript]
final class ChatAgentTextData extends JournalData
{
    /**
     * @param  DriverTextType  $type
     * @param  int  $number  the number of the text within its turn
     * @param  int  $position  the place of the last words in the text, from one
     * @param  string  $words
     */
    public function __construct(
        public readonly DriverTextType $type,
        public readonly int $number,
        public readonly int $position,
        public readonly string $words,
    ) {}

    /**
     * The words of the piece.
     */
    public static function fromPiece(TurnTextPiece $piece): self
    {
        return new self($piece->type, $piece->number, $piece->position, $piece->words);
    }

    /**
     * The text with the next words of it at its end.
     */
    public function withWords(self $next): self
    {
        return new self($next->type, $next->number, $next->position, $this->words.$next->words);
    }
}
