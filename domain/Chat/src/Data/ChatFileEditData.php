<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Drivers\HookPayload;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One file a chat's agent changed, as the File edits panel shows it: its path, how many lines it added and removed,
 * and the changed lines with the context around them.
 */
#[TypeScript]
final class ChatFileEditData extends Data
{
    /**
     * @param  list<ChatDiffRowData>  $rows
     */
    public function __construct(
        public readonly string $key,
        public readonly string $path,
        public readonly int $added,
        public readonly int $removed,
        #[DataCollectionOf(ChatDiffRowData::class)]
        public readonly array $rows,
    ) {}

    /**
     * The edit an edit tool's finished call answered; none when it names no file or answered no change.
     *
     * @return Option<self>
     */
    public static function ofFinishedCall(DriverRunHookCallResource $finish): Option
    {
        $payload = HookPayload::fromArray($finish->payload);
        $path = $payload->editedFilePath();
        $rows = ChatDiffRowData::collect($payload->patchLines());
        $isChange = $path !== '' && $rows !== [];

        if (! $isChange) {
            return None::create();
        }

        return new Some(self::ofRows($finish->id, $path, array_values($rows)));
    }

    /**
     * The edit of the file with its rows, counting the lines added and removed.
     *
     * @param  list<ChatDiffRowData>  $rows
     * @return self
     */
    private static function ofRows(string $key, string $path, array $rows): self
    {
        $added = self::countOf($rows, ChatDiffRowData::ADDED);
        $removed = self::countOf($rows, ChatDiffRowData::REMOVED);

        return new self($key, $path, $added, $removed, $rows);
    }

    /**
     * How many of the rows are of the type.
     *
     * @param  list<ChatDiffRowData>  $rows
     * @return int
     */
    private static function countOf(array $rows, string $type): int
    {
        $count = 0;

        foreach ($rows as $row) {
            $count += $row->type === $type ? 1 : 0;
        }

        return $count;
    }
}
