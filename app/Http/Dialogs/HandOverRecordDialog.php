<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Engine\Records\Commands\HandOverRecord\HandOverRecordCommand;
use App\Engine\Records\RecordOwnerFilter;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\DialogComponent;
use App\Http\Data\RecordReceiversData;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use App\Http\Support\ReceiverChoiceReader;
use App\Http\Support\ShownRecordReader;
use App\Models\User;
use Override;

/**
 * Who a record goes to: each agent by its chat, and each user. The agent that has it can go on finding it.
 */
#[DialogComponent('components/dialog/RecordReceiversDialog')]
final readonly class HandOverRecordDialog implements PageDialog
{
    public function __construct(
        private DialogRequest $request,
        private ShownRecordReader $records,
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
        $text = $this->request->recordId();
        $ownerId = $this->owners->ownerIdOf($this->records->referenceTo($text));

        return RecordReceiversData::from([
            'title' => __('core.receivers.hand_over.title'),
            'line' => $this->records->titleOf($text),
            'searchLabel' => __('core.receivers.find_chat'),
            'emptyLabel' => __('core.receivers.none_found'),
            'groups' => $this->choices->receivers($ownerId->getOrElse('')),
            'action' => ReaderActionAddress::withoutRecord(HandOverRecordCommand::class, [
                'record' => $text,
                'notice' => __('core.receivers.hand_over.done'),
            ]),
            'submitLabel' => __('core.receivers.hand_over.submit'),
            'keepLabel' => $ownerId->flatMap($this->keepLabelOf(...)),
        ]);
    }

    /**
     * The words that keep it shared with the one who has it; none for a user, who finds every record.
     *
     * @param  string  $ownerId
     * @return Option<string>
     */
    private function keepLabelOf(string $ownerId): Option
    {
        return Option::fromArraysValue($this->names->namesOf([$ownerId]), $ownerId)
            ->filterNot(static fn (): bool => User::query()->whereKey($ownerId)->exists())
            ->map(static fn (string $name): string => __('core.receivers.hand_over.keep', ['name' => $name]));
    }
}
