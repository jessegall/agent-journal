<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The message a chat message answers, as the line above it shows it: its author, whether that is the
 * viewer, and the start of its text.
 */
#[TypeScript]
final class ChatReplyData extends JournalData
{
    /**
     * The shown characters.
     */
    private const int SHOWN_CHARACTERS = 140;

    /**
     * The characters of the message the shown ones are taken from, so a long message is not read whole.
     */
    private const int READ_CHARACTERS = 600;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $authorName,
        public readonly string $text,
        public readonly bool $isByViewer,
    ) {}

    /**
     * The reply line of an answered message: the start of its text on one line, without the marks of its markdown.
     */
    public static function ofMessage(string $id, string $authorName, string $body, bool $isByViewer): self
    {
        return new self($id, $authorName, self::startOf($body, self::SHOWN_CHARACTERS), $isByViewer);
    }

    /**
     * The start of the text on one line, without the marks of its markdown.
     */
    public static function startOf(string $body, int $characters): string
    {
        // Escaped, as a tag the writer typed is part of the text and no mark-up.
        $html = Str::markdown(Str::substr($body, 0, self::READ_CHARACTERS), ['html_input' => 'escape']);
        $text = html_entity_decode(strip_tags($html));

        return Str::limit(Str::squish($text), $characters);
    }
}
