<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Records\AudienceReader;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Models\RecordShare;

/**
 * Says of each record of a list with whom it is shared.
 */
final readonly class RecordSharingReader
{
    public function __construct(private AudienceReader $audiences) {}

    /**
     * The words on who finds each record as well, by the id of the record: the first by name and how many more there are.
     * One that is not shared, or only with somebody who is gone, is left out.
     *
     * @param  string  $type
     * @param  list<string>  $recordIds
     * @return array<string, string>
     */
    public function wordsOf(string $type, array $recordIds): array
    {
        $shares = RecordShare::query()->forRecords($type, $recordIds)->inPartsById()->collect();

        if ($shares->isEmpty()) {
            return [];
        }

        $names = $this->audiences->namesOf(
            $shares->map(static fn (RecordShare $share): Audience => $share->audience())->values()->all(),
        );

        return $shares
            ->filter(static fn (RecordShare $share): bool => array_key_exists($share->audience_id, $names))
            ->groupBy('record_id')
            ->map(static fn ($shared): string => self::wordsFor($names[$shared[0]->audience_id], $shared->count() - 1))
            ->all();
    }

    /**
     * The words for one that is shared with the first and with as many more.
     */
    private static function wordsFor(string $name, int $moreCount): string
    {
        if ($moreCount === 0) {
            return __('core.list.shared_with.one', ['name' => $name]);
        }

        return __('core.list.shared_with.more', [
            'name' => $name,
            'count' => $moreCount,
        ]);
    }
}
