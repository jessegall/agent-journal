<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverNames\Http\Pages;

final class NotePage extends Data
{
    #[ResolvedBy(NoteTextDataResolver::class)]
    public NoteTextData $text;

    #[ResolvedBy(RecordsDataResolver::class)]
    public array $records;

    #[ResolvedBy(ChatNoteHistoryDataResolver::class)]
    public NoteHistoryData $history;

    #[ResolvedBy(SharedCountDataResolver::class)]
    public int $count;
}

final class OtherNotePage extends Data
{
    #[ResolvedBy(SharedCountDataResolver::class)]
    public int $total;
}
