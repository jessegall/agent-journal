<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Some;
use App\Engine\Records\Commands\HandOverRecordsOf\HandOverRecordsOfCommand;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\DialogComponent;
use App\Http\Data\RecordReceiversData;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use App\Http\Support\ReceiverChoiceReader;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Who gets every record of one type a deleted agent left. It is opened with the type and the agent, such as
 * document:01J....
 */
#[DialogComponent('components/dialog/RecordReceiversDialog')]
final readonly class HandOverRecordsOfDialog implements PageDialog
{
    public function __construct(
        private DialogRequest $request,
        private RecordOwnerFilter $owners,
        private ReceiverChoiceReader $choices,
        private ActorNameReader $names,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): RecordReceiversData
    {
        $left = RecordReference::findInText($this->request->recordId())->getOrThrow(new NotFoundHttpException());
        $count = count($this->owners->idsOwnedBy($left->type, $left->id));

        if ($count === 0) {
            throw new NotFoundHttpException();
        }

        return RecordReceiversData::from([
            'title' => trans_choice('core.receivers.hand_over.title_all', $count),
            'line' => $this->names->nameOrGone($left->id),
            'searchLabel' => __('core.receivers.find_chat'),
            'emptyLabel' => __('core.receivers.none_found'),
            'groups' => $this->choices->receivers(new Some($left->id)),
            'action' => ReaderActionAddress::withoutRecord(HandOverRecordsOfCommand::class, [
                'type' => $left->type,
                'owner' => $left->id,
                'notice' => __('core.receivers.hand_over.done'),
            ]),
            'submitLabel' => __('core.receivers.hand_over.submit'),
        ]);
    }
}
