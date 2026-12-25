<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Contracts\TransferableRecord;
use App\Engine\Records\Events\RecordShareEvent;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use App\Http\Data\RecordReaderData;
use App\Http\Dto\OwnerGroup;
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
    public function addTo(RecordReaderData $reader, RecordReference $record): RecordReaderData
    {
        if ($this->sharing->actionsFor($record) === []) {
            return $reader;
        }

        $group = $this->pills->groupOf($record);
        $shown = $reader->withPills($this->pills->pillsOf($record, $group));
        $isGone = $group->map(static fn (OwnerGroup $of): bool => $of->isGone)->getOrElse(false);

        $type = $this->records->classOf($record->type);

        if (! $isGone || ! Reflector::matchesType($type, TransferableRecord::class)) {
            return $shown;
        }

        return $shown->withLeadingAction(
            RecordShareMenuExtension::handOver($record)->named(__('core.receivers.hand_over.submit')),
        );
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
