<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Projects\Enums\TransferDirection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Present;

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
        #[Present]
        #[DataCollectionOf(TransferChangeData::class)]
        public readonly array $sending,
        #[Present]
        #[DataCollectionOf(TransferChangeData::class)]
        public readonly array $getting,
        #[Present]
        public readonly array $unsupported,
    ) {}

    /**
     * The paths a transfer in the direction would change.
     *
     * @param  TransferDirection  $direction
     * @return list<string>
     */
    public function pathsToward(TransferDirection $direction): array
    {
        return array_map(self::pathOf(...), $this->changesToward($direction));
    }

    /**
     * The changes a transfer in the direction would make.
     *
     * @param  TransferDirection  $direction
     * @return list<TransferChangeData>
     */
    public function changesToward(TransferDirection $direction): array
    {
        if ($direction->is(TransferDirection::Send)) {
            return $this->sending;
        }

        return $this->getting;
    }

    /**
     * The paths a transfer in the direction moves unless the owner chooses otherwise: every change only one side made to
     * a tracked file.
     *
     * @param  TransferDirection  $direction
     * @return list<string>
     */
    public function defaultPathsToward(TransferDirection $direction): array
    {
        $defaults = array_filter($this->changesToward($direction), self::isMovedByDefault(...));
        $paths = array_map(self::pathOf(...), $defaults);

        return array_values($paths);
    }

    /**
     * The paths the owner chose, or the default paths when they have made no choice.
     *
     * @param  list<string>  $chosen
     * @param  TransferDirection  $direction
     * @param  Option<TransferPreviewData>  $preview
     * @return list<string>
     */
    public static function selectedPaths(array $chosen, TransferDirection $direction, Option $preview): array
    {
        if ($chosen !== []) {
            return $chosen;
        }

        return $preview->map(static fn (self $value): array => $value->defaultPathsToward($direction))->getOrElse([]);
    }

    /**
     * Whether a transfer moves the change unless the owner chooses otherwise.
     */
    private static function isMovedByDefault(TransferChangeData $change): bool
    {
        return $change->isMovedByDefault();
    }

    /**
     * The path of the change.
     */
    private static function pathOf(TransferChangeData $change): string
    {
        return $change->path;
    }

    /**
     * Each change as a line with its direction, type, size, tracking and path, split by tabs, then each file neither side
     * can send.
     *
     * @return list<string>
     */
    public function printedLines(): array
    {
        $sending = array_map(
            static fn (TransferChangeData $change): string => $change->printedLine('send'),
            $this->sending,
        );

        $getting = array_map(
            static fn (TransferChangeData $change): string => $change->printedLine('get'),
            $this->getting,
        );

        $unsupported = array_map(static fn (string $path): string => "unsupported\t{$path}", $this->unsupported);

        return [...$sending, ...$getting, ...$unsupported];
    }
}
