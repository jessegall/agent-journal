<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverNames\Http\Pages;

final class NotePage extends Data
{
    #[Resolver(NoteTextResolver::class)]
    public NoteTextData $text;

    #[Resolver(RecordsResolver::class)]
    public array $records;

    #[Resolver(ChatNoteHistoryResolver::class)]
    public NoteHistoryData $history;

    #[Resolver(SharedCountResolver::class)]
    public int $count;
}

final class OtherNotePage extends Data
{
    #[Resolver(SharedCountResolver::class)]
    public int $total;
}
