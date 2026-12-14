<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What differs between the linked machine and the journal, per direction, and the files neither side can send.
 */
final class TransferPreviewData extends JournalData
{
    /**
     * @param  list<TransferChangeData>  $sending
     * @param  list<TransferChangeData>  $getting
     * @param  list<string>  $unsupported
     */
    public function __construct(
        #[DataCollectionOf(TransferChangeData::class)]
        public readonly array $sending,
        #[DataCollectionOf(TransferChangeData::class)]
        public readonly array $getting,
        public readonly array $unsupported,
    ) {}

    /**
     * Each change as a line with its direction, type, size, tracking and path, split by tabs, then each file neither side
     * can send.
     *
     * @return list<string>
     */
    public function printedLines(): array
    {
        $sending = array_map(static fn (TransferChangeData $change): string => $change->printedLine('send'), $this->sending);
        $getting = array_map(static fn (TransferChangeData $change): string => $change->printedLine('get'), $this->getting);
        $unsupported = array_map(static fn (string $path): string => "unsupported\t{$path}", $this->unsupported);

        return [
            ...$sending,
            ...$getting,
            ...$unsupported,
        ];
    }
}
