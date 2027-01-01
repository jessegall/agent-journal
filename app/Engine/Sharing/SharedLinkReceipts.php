<?php

declare(strict_types=1);

namespace App\Engine\Sharing;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Data\SharedLinkReceiptData;
use App\Engine\Records\Models\SharedLink;
use App\Engine\Records\RecordReference;
use App\Engine\Records\Resources\SharedLinkResource;
use Illuminate\Support\Carbon;

/**
 * The receipt of the press that made the open link of a record.
 */
final readonly class SharedLinkReceipts
{
    /**
     * The receipt when these very inputs, their presser among them, made the link as it is now; none for anything else.
     *
     * @param  RecordReference  $record
     * @param  string  $operationId
     * @param  string  $inputs
     * @return Option<SharedLinkReceiptData>
     */
    public function again(RecordReference $record, string $operationId, string $inputs): Option
    {
        $link = SharedLink::query()->forRecords($record->type, [$record->id])->open()->option()
            ->filter(static fn (SharedLink $link): bool => $link->operation_id === $operationId
                && $link->operation_digest === $inputs);

        foreach ($link as $made) {
            return new Some($this->of($made->asResource()));
        }

        return new None();
    }

    /**
     * The receipt as it stands on the link.
     */
    public function of(SharedLinkResource $link): SharedLinkReceiptData
    {
        return SharedLinkReceiptData::from([
            ...$link->receipt,
            'generation' => $link->generation,
            'expiresAt' => $link->expiresAt->map(static fn (Carbon $end): string => $end->utc()->toIso8601String()),
        ]);
    }
}
