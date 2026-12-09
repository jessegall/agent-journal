<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverNames\Http\Pages;

use App\Http\Attributes\DataResolver;

final class NotePage extends Data
{
    #[DataResolver(NoteTextDataResolver::class)]
    public NoteTextData $text;

    #[DataResolver(RecordsDataResolver::class)]
    public array $records;

    #[DataResolver(ChatNoteHistoryDataResolver::class)]
    public NoteHistoryData $history;

    #[DataResolver(SharedCountDataResolver::class)]
    public int $count;
}

final class OtherNotePage extends Data
{
    #[DataResolver(SharedCountDataResolver::class)]
    public int $total;
}
