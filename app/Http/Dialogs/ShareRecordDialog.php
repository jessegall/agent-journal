<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Engine\Records\Commands\ShareRecordWithOnly\ShareRecordWithOnlyCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Records\RecordOwnerFilter;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\DialogComponent;
use App\Http\Data\RecordReceiversData;
use App\Http\Dialogs\Contracts\PageDialog;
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
        ]);
    }
}
