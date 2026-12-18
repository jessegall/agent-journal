<?php

declare(strict_types=1);

namespace Tests\Fixtures\LazyPageObjects;

use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use Illuminate\Http\Request;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

final class NotePage extends PageObject
{
    #[DataResolver(NoteResolver::class)]
    public NoteData $note;

    /** @var Lazy|list<NoteData> */
    #[DataResolver(NoteResolver::class)]
    public Lazy|array $notes;

    /** @var list<string> */
    #[DataResolver(NoteResolver::class)]
    public array $tags;

    #[DataResolver(NoteResolver::class)]
    public ClosureLazy|NoteData $shownNote;

    #[DataResolver(NoteResolver::class)]
    public OptionalProp|NoteData|null $draft;

    public string $title;

    public int|null $count;

    /** @var Option<string> */
    public Option $sender;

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
