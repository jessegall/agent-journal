<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The message a chat message answers, as the line above it shows it: its author and the start of its text.
 */
#[TypeScript]
final class ChatReplyData extends JournalData
{
    /**
     * The shown characters.
     */
    private const int SHOWN_CHARACTERS = 140;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $authorName,
        public readonly string $text,
    ) {}

    /**
     * The reply line of an answered message, its text cut to the start.
     */
    public static function ofMessage(string $id, string $authorName, string $body): self
    {
        $start = Str::limit($body, self::SHOWN_CHARACTERS);

        return new self($id, $authorName, $start);
    }
}
