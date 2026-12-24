<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Chat\Dto\MarkPreview;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Enums\MarkDetailType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * A new chat mark: what the actor is doing and what it is about.
 */
final class CreateChatMarkData extends CommandData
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
        public readonly string $subject,
        public readonly Icon|Optional $icon = new Optional(),
        public readonly array|Optional $details = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  ChatMarkType  $type
     * @param  string  $subject
     * @param  Icon|Optional  $icon
     * @param  array<string, string>|Optional  $details
     * @return static
     */
    public static function new(
        ChatMarkType $type,
        string $subject,
        Icon|Optional $icon = new Optional(),
        array|Optional $details = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The mark of the dockable's record.
     */
    public static function fromDockable(Dockable $dockable): self
    {
        return self::ofRecord($dockable->record());
    }

    /**
     * The mark that gives a record its place in a chat.
     */
    public static function ofRecord(RecordReference $record): self
    {
        return self::new(ChatMarkType::Record, $record->toText());
    }

    /**
     * The line of an action, in the safe words and with the icon its domain declares.
     */
    public static function ofAction(MarkPreview $preview): self
    {
        return self::new(ChatMarkType::Activity, $preview->title, $preview->icon);
    }

    /**
     * The line of a request of the tool, in the words its owner gives at display, with its owner's icon and the few
     * words of the request the chat may show.
     *
     * @param  string  $toolName
     * @param  Icon  $icon
     * @param  Option<string>  $detail
     * @return self
     */
    public static function requestOf(string $toolName, Icon $icon, Option $detail = new None()): self
    {
        $details = $detail->map(static fn (string $words): array => [MarkDetailType::Given->value => $words]);

        return self::new(ChatMarkType::Using, $toolName, $icon, $details->getOrElse([]));
    }

    /**
     * The line of a request of the tool the journal refused, with the plain reason only.
     */
    public static function refusalOf(string $toolName): self
    {
        return self::new(ChatMarkType::Refused, $toolName, details: [
            MarkDetailType::Refusal->value => __('chat.mark_summary.request_refused'),
        ]);
    }
}
