<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Commands\ShareRecordWithOnly\ShareRecordWithOnlyCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\DialogComponent;
use App\Http\Data\RecordReceiversData;
use App\Http\Data\ShareSectionData;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Dialogs\Contracts\ShareSectionSource;
use App\Http\Requests\DialogRequest;
use App\Http\Support\ReceiverChoiceReader;
use App\Http\Support\ShownRecordReader;
use Override;

/**
 * With whom a record is shared: each project whole and each agent, chosen or not.
 */
#[DialogComponent('components/dialog/RecordReceiversDialog')]
final readonly class ShareRecordDialog implements PageDialog
{
    public function __construct(
        private DialogRequest $request,
        private ShownRecordReader $records,
        private RecordOwnerFilter $owners,
        private ReceiverChoiceReader $choices,
        private Journal $journal,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): RecordReceiversData
    {
        $text = $this->request->recordId();
        $record = $this->records->referenceTo($text);

        $this->records->assertSharable($text);

        $shared = RecordShare::query()->ofRecord($record)->get()
            ->map(static fn (RecordShare $share): Audience => $share->audience())
            ->values()
            ->all();

        return RecordReceiversData::from([
            'title' => __('core.receivers.share.title'),
            'line' => $this->records->titleOf($text),
            'searchLabel' => __('core.receivers.find_agent'),
            'emptyLabel' => __('core.receivers.none_found'),
            'groups' => $this->choices->audiences($shared, $this->owners->ownerIdOf($record)),
            'action' => ReaderActionAddress::withoutRecord(ShareRecordWithOnlyCommand::class, [
                'record' => $text,
                ...ReaderActionAddress::QUIET,
            ]),
            'takesSeveral' => true,
            'clearLabel' => __('core.receivers.share.stop'),
            'note' => $this->records->shareNoteOf($text),
            'section' => $this->sectionFor($record),
        ]);
    }

    /**
     * The part a domain puts above the choices; none while none has one for the record.
     *
     * @param  RecordReference  $record
     * @return Option<ShareSectionData>
     */
    private function sectionFor(RecordReference $record): Option
    {
        $sources = $this->journal->extensions()->implementing(ShareSectionSource::class)->make();

        foreach ($sources as $source) {
            foreach ($source->sectionFor($record) as $section) {
                return new Some($section);
            }
        }

        return new None();
    }
}
