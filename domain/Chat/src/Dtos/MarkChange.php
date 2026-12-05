<?php

declare(strict_types=1);

namespace Domain\Chat\Dtos;

use App\Actors\ActorReference;
use App\States\Data\ChangeOrigin;
use App\States\Data\FactAddress;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\Contracts\Identifiable;
use Carbon\CarbonImmutable;
use Domain\Chat\Data\MarkSnapshot;
use Domain\Chat\Enums\MarkPosition;
use Domain\Chat\Models\ActivityMark;
use Spatie\LaravelData\Dto;

/**
 * One change a chat mark makes in one chat: the fact's origin and captured address, the source the mark stands for,
 * its version, when it first showed, what it shows and where.
 */
final class MarkChange extends Dto
{
    /**
     * The source type of a mark that stands for one occurrence only, never read as a record.
     */
    public const string OCCURRENCE_TYPE = 'chat.occurrence';

    private function __construct(
        public readonly ChangeOrigin $origin,
        public readonly FactAddress $address,
        public readonly RecordIdentity $source,
        public readonly int $version,
        public readonly string $firstVisibleAt,
        public readonly MarkSnapshot $snapshot,
        public readonly MarkPosition $position,
    ) {}

    /**
     * The chat the change shows in.
     */
    public function chatId(): string
    {
        return $this->address->inbox->id;
    }

    /**
     * Who in that chat the change is addressed to.
     */
    public function recipient(): ActorReference
    {
        return $this->address->recipient;
    }

    /**
     * A line of its own for one occurrence, such as a skill read: its one version shows when it happened.
     */
    public static function occurrence(ChangeOrigin $origin, FactAddress $address, MarkSnapshot $snapshot): self
    {
        $source = new RecordIdentity(self::OCCURRENCE_TYPE, $origin->occurrenceId);

        return new self($origin, $address, $source, 1, $origin->at, $snapshot, MarkPosition::Line);
    }

    /**
     * A newer view of a record docked as a card, such as a run: a higher revision replaces what an older one showed.
     */
    public static function card(
        ChangeOrigin $origin,
        FactAddress $address,
        RecordIdentity $source,
        int $revision,
        CarbonImmutable $firstVisibleAt,
        MarkSnapshot $view,
    ): self {
        $shownAt = $firstVisibleAt->toIso8601ZuluString('microsecond');

        return new self($origin, $address, $source, $revision, $shownAt, $view, MarkPosition::Docked);
    }

    /**
     * What the transcript places: the docked record itself, or the mark for a line of its own.
     */
    public function positionSource(ActivityMark $mark): Identifiable
    {
        if ($this->docksSource()) {
            return $this->source;
        }

        return $mark;
    }

    public function docksSource(): bool
    {
        return $this->position === MarkPosition::Docked;
    }
}
