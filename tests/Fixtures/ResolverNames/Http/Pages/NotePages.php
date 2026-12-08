<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverNames\Http\Pages;

final class NotePage extends Data
{
    #[ResolvedBy(NoteTextResolver::class)]
    public NoteTextData $text;

    #[ResolvedBy(RecordsResolver::class)]
    public array $records;

    #[ResolvedBy(ChatNoteHistoryResolver::class)]
    public NoteHistoryData $history;

    #[ResolvedBy(SharedCountResolver::class)]
    public int $count;
}

final class OtherNotePage extends Data
{
    #[ResolvedBy(SharedCountResolver::class)]
    public int $total;
}
