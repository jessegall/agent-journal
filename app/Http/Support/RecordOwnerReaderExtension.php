<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Contracts\TransferableRecord;
use App\Engine\Records\Events\RecordShareEvent;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use App\Http\Data\ReaderAdditionData;
use App\Http\Dto\OwnerGroup;
use App\Http\Enums\ReaderPart;
use App\Http\Menus\RecordShareMenuExtension;
use App\Http\Pages\Contracts\ReaderExtension;
use Override;

/**
 * Shows on a record that belongs to somebody the chat it stands in and with whom it is shared. What a deleted agent left
 * offers to go to another first.
 */
final readonly class RecordOwnerReaderExtension implements ReaderExtension
{
    public function __construct(
        private RecordShareMenuExtension $sharing,
        private RecordOwnerPillReader $pills,
        private RecordTypeRegistry $records,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function part(): ReaderPart
    {
        return ReaderPart::Owners;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(ReaderAdditionData $added, RecordReference $record): ReaderAdditionData
    {
        if ($this->sharing->actionsFor($record) === []) {
            return $added;
        }

        $group = $this->pills->groupOf($record);
        $shown = $added->withPills($this->pills->pillsOf($record, $group));

        if (! $this->isLeftBehind($record, $group)) {
            return $shown;
        }

        return $shown->withLeadingAction(
            RecordShareMenuExtension::handOver($record)->named(__('core.receivers.hand_over.submit')),
        );
    }

    /**
     * Whether a deleted agent left the record, which can go to another.
     *
     * @param  RecordReference  $record
     * @param  Option<OwnerGroup>  $group  the one it stands under
     * @return bool
     */
    private function isLeftBehind(RecordReference $record, Option $group = new None()): bool
    {
        $type = $this->records->classOf($record->type);

        return Reflector::matchesType($type, TransferableRecord::class)
            && $group->filter(static fn (OwnerGroup $of): bool => $of->isGone)->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(RecordReference $record): array
    {
        if ($this->sharing->actionsFor($record) === []) {
            return [];
        }

        return [RecordShareEvent::class];
    }
}
