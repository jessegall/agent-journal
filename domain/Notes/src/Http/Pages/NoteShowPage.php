<?php

declare(strict_types=1);

namespace Domain\Notes\Http\Pages;

use App\Engine\Options\Option;
use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Notes\Http\Layouts\NotesPageLayout;
use Domain\Notes\Http\Requests\NoteRequest;
use Domain\Notes\Http\Requests\NoteShowRequest;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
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

    #[Hidden, FromContainer(NoteRequest::class)]
    public NoteRequest $request;

    #[RecordReader(NoteRequest::class)]
    public LiveProp|RecordReaderData $reader;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function shownProject(): Option
    {
        return Option::fromValue($this->request->record()->project_id->getOrElse(null));
    }
}
