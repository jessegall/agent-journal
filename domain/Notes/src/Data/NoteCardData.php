<?php

declare(strict_types=1);

namespace Domain\Notes\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\StateTone;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Notes\Models\Note;
use Illuminate\Support\Str;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a note: its number, its project and its title, with the start of its text under it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class NoteCardData extends RecordCardData
{
    /**
     * The component that draws the start of the text, by its path from the domain's resources/js folder.
     */
    private const string BODY = 'exports/NoteCardBody';

    /**
     * How many characters of the text the card shows.
     */
    private const int START_LENGTH = 280;

    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        string $href,
        public readonly string $start,
    ) {
        $body = PageComponentData::ofPage(self::class, self::BODY);

        parent::__construct($label, $title, Icon::Note, $badge, RecordCardStatus::Open, $href, $body);
    }

    /**
     * The card of the note, read with its project.
     */
    public static function fromNote(Note $note): self
    {
        $project = $note->projectName();

        $badge = ReaderStateData::from([
            'label' => $project,
            'tone' => StateTone::Quiet,
        ]);

        $label = __('notes.card.label', ['number' => $note->number]);
        $start = Str::limit(SafeMarkdown::plainTextOf($note->text), self::START_LENGTH);
        $card = new self($label, $note->title, $badge, route('notes.show', $note->id), $start);

        return $card->withValue(RecordCardValueData::text($project));
    }
}
