<?php

declare(strict_types=1);

namespace Tests\Fixtures\LazyPageObjects;

use App\Http\Attributes\ResolvedBy;
use App\Http\Pages\PageObject;
use Illuminate\Http\Request;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

final class NotePage extends PageObject
{
    #[ResolvedBy(NoteResolver::class)]
    public NoteData $note;

    /** @var Lazy|list<NoteData> */
    #[ResolvedBy(NoteResolver::class)]
    public Lazy|array $notes;

    /** @var list<string> */
    #[ResolvedBy(NoteResolver::class)]
    public array $tags;

    #[ResolvedBy(NoteResolver::class)]
    public ClosureLazy|NoteData $shownNote;

    #[ResolvedBy(NoteResolver::class)]
    public OptionalProp|NoteData|null $draft;

    public string $title;

    public int|null $count;

    public static NoteData $example;

    #[Hidden, FromContainer(Request::class)]
    public Request $request;

    protected NoteData $kept;

    public function __construct(
        #[Hidden, FromContainer(Request::class)]
        public readonly Request $shownRequest,
        public readonly bool $isOpen,
        public readonly NoteData $first,
    ) {}

    public function component(): string
    {
        return 'notes/Note';
    }
}
