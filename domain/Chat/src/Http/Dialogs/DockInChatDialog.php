<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Dialogs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\ReceiverChoiceData;
use App\Http\Data\ReceiverGroupData;
use App\Http\Data\RecordReceiversData;
use App\Http\Dialogs\ReceiversDialog;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Requests\DialogRequest;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Support\DockableRecordReader;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Docks a record in one of the chats the viewer writes in: the newest of them, and the others by their name.
 */
final readonly class DockInChatDialog extends ReceiversDialog
{
    /**
     * The most chats offered at once.
     */
    private const int CHAT_LIMIT = 20;

    public function __construct(
        private DialogRequest $request,
        private DockableRecordReader $dockables,
        private RecordTypeRegistry $records,
        private InboxesApi $inboxes,
        private CurrentActor $current,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): RecordReceiversData
    {
        $text = $this->request->recordId();

        $record = $this->dockables->find($text)->flatMap($this->shownToViewer(...))
            ->getOrThrow(new NotFoundHttpException());

        return RecordReceiversData::from([
            'title' => __('chat.dock_form.label'),
            'line' => self::titleOf($record),
            'searchLabel' => __('chat.dock_form.search'),
            'emptyLabel' => __('chat.dock_form.none_found'),
            'groups' => [$this->chats()],
            'action' => ReaderActionAddress::withoutRecord(CreateDockItemCommand::class, ['record' => $text]),
            'takesSeveral' => false,
            'submitLabel' => __('chat.dock_form.label'),
            'field' => 'inbox',
            'searchesServer' => true,
        ]);
    }

    /**
     * The record as the viewer is shown it; none when the viewer may not see it.
     *
     * @param  RootModel  $record
     * @return Option<RootModel>
     */
    private function shownToViewer(RootModel $record): Option
    {
        return $this->records->findShownRecord(RecordReference::of($record));
    }

    /**
     * The chats that hold the words, the newest first and the first of them chosen.
     */
    private function chats(): ReceiverGroupData
    {
        $filters = InboxFilters::writableBy($this->current->actor())
            ->listed()
            ->matching(ArchiveFilter::Active)
            ->labelContains($this->request->searchWords())
            ->limit(self::CHAT_LIMIT);

        $choices = $this->inboxes->findMany($filters)->map(self::choiceOf(...))->values()->all();

        if ($choices !== []) {
            $choices[0] = $choices[0]->chosenWhen(true);
        }

        return ReceiverGroupData::from([
            'title' => __('chat.dock_form.chats'),
            'choices' => $choices,
        ]);
    }

    /**
     * The chat as a choice.
     */
    private static function choiceOf(InboxContract $inbox): ReceiverChoiceData
    {
        return ReceiverChoiceData::withIcon($inbox->id, $inbox->label, Icon::Speech);
    }

    /**
     * The title of the record as its list shows it; none for one that stands in no list.
     *
     * @param  RootModel  $record
     * @return Option<string>
     */
    private static function titleOf(RootModel $record): Option
    {
        if ($record instanceof ListedRecord) {
            return new Some($record->toListItem()->label);
        }

        return new None();
    }
}
