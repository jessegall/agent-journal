<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use App\Enums\Icon;
use App\Http\Pages\Dto\MarkPreview;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Chat\Enums\ChatMarkType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * A new chat mark: what the actor is doing and what it is about.
 */
final class CreateChatMarkData extends JournalData
{
    /**
     * @param  ChatMarkType  $type
     * @param  string  $subject
     * @param  Icon|Optional  $icon
     * @param  array<string, string>|Optional  $details
     */
    public function __construct(
        public readonly ChatMarkType $type,
        #[Trimmed]
        #[Max(200)]
        public readonly string $subject = '',
        public readonly Icon|Optional $icon = new Optional(),
        public readonly array|Optional $details = new Optional(),
    ) {}

    /**
     * The value with only its type given.
     */
    public static function fromChatMarkType(ChatMarkType $type): self
    {
        return self::from(['type' => $type]);
    }

    /**
     * The mark of the dockable's record.
     */
    public static function fromDockable(Dockable $dockable): self
    {
        return new self(ChatMarkType::Record, $dockable->record()->toText());
    }

    /**
     * The line of an action, in the safe words and with the icon its domain declares.
     */
    public static function ofAction(MarkPreview $preview): self
    {
        return new self(ChatMarkType::Activity, $preview->title, $preview->icon);
    }

    /**
     * The line of a request of the tool, in the words its owner gives at display, with its owner's icon.
     */
    public static function requestOf(string $toolName, Icon $icon): self
    {
        return new self(ChatMarkType::Using, $toolName, $icon);
    }

    /**
     * The line of a request of the tool the journal refused, with the plain reason only.
     */
    public static function refusalOf(string $toolName): self
    {
        return new self(ChatMarkType::Refused, $toolName, details: [
            __('chat.mark.refusal_label') => __('chat.mark_summary.request_refused'),
        ]);
    }
}
