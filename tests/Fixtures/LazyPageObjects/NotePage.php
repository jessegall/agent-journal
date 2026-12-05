<?php

declare(strict_types=1);

namespace Tests\Fixtures\LazyPageObjects;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use Illuminate\Http\Request;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

final class NotePage extends PageObject
{
    #[Resolver(NoteResolver::class)]
    public NoteData $note;

    /** @var Lazy|list<NoteData> */
    #[Resolver(NoteResolver::class)]
    public Lazy|array $notes;

    /** @var list<string> */
    #[Resolver(NoteResolver::class)]
    public array $tags;

    #[Resolver(NoteResolver::class)]
    public ClosureLazy|NoteData $shownNote;

    #[Resolver(NoteResolver::class)]
    public OptionalProp|NoteData|null $draft;

    public string $title;

    public ?int $count;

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
