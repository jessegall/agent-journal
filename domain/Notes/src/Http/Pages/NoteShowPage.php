<?php

declare(strict_types=1);

namespace Domain\Notes\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Layouts\Concerns\SendsRecordParts;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Notes\Http\Layouts\NotesPageLayout;
use Domain\Notes\Http\NotePageReader;
use Domain\Notes\Http\Requests\NoteRequest;
use Domain\Notes\Http\Requests\NoteShowRequest;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One note beside the list. Opening it changes nothing.
 */
#[TypeScript]
#[PageRequest(NoteShowRequest::class)]
#[Route('/notes/{note}', 'notes.show')]
final class NoteShowPage extends NotesPageLayout
{
    use HasRecordReader;
    use SendsRecordParts;

    #[Hidden, FromContainer(NoteRequest::class)]
    public NoteRequest $request;

    #[DataResolver(NotePageReader::class)]
    public LiveProp|RecordReaderData $reader;

    /**
     * The note's own name, for the browser's tab.
     */
    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->request->record()->title);
    }
}
