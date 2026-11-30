<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Data\Pages\RecordCard;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Field\Enums\FieldStyle;
use App\Http\Components\Field\LayoutField;
use App\Http\Components\Field\LayoutFieldData;
use App\Http\Components\Form\Enums\FormStyle;
use App\Http\Components\Form\LayoutForm;
use App\Http\Components\Form\LayoutFormData;
use App\Http\Components\Menu\LayoutMenu;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Publication\PublicationTab;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Page;
use App\Navigation\Contracts\RecordMenus;
use App\Sessions\Contracts\AgentDirectory;
use App\Settings\Enums\ActionMethod;
use App\Support\HomeAgent;
use Closure;
use Domain\Comments\Contracts\CommentResolver;
use Domain\Comments\Data\CommentList;
use Domain\Comments\Data\RecordCommentsPartData;
use Domain\Comments\Data\RecordReadsData;
use Domain\Comments\Http\Pages\Records\Partials\RecordComments;
use Domain\Documents\Data\DocumentCommentsPartData;
use Domain\Documents\Data\DocumentFeedbackPartData;
use Domain\Documents\Data\DocumentRecipientData;
use Domain\Documents\Data\DocumentView;
use Domain\Documents\Data\DraftEditorPartData;
use Domain\Documents\Data\DraftState;
use Domain\Documents\Data\RecordInspection;
use Domain\Documents\Data\RecordLinksPartData;
use Domain\Documents\Data\RecordSharePartData;
use Domain\Documents\Data\RecoverDraftPartData;
use Domain\Documents\Data\RevisionCard;
use Domain\Documents\Data\SettlementCard;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Enums\AttentionStatus;
use Domain\Documents\Enums\EditingStatus;
use Domain\Documents\Http\Pages\Documents\Partials\DocumentComments;
use Domain\Documents\Http\Pages\Documents\Partials\DocumentFeedback;
use Domain\Documents\Http\Pages\Documents\Partials\DraftEditor;
use Domain\Documents\Http\Pages\Documents\Partials\RecordLinks;
use Domain\Documents\Http\Pages\Documents\Partials\RecordShare;
use Domain\Documents\Http\Pages\Documents\Partials\RecoverForm;
use Spatie\LaravelData\Optional;

/**
 * A document in the library's reader: its title, label, revision, actions and abstract, the editing part that stays
 * mounted across tabs, then the chosen tab: Text to comment on, History of revisions, Links, or Details with its
 * settlements, Settle and Share.
 */
final readonly class DocumentsShow extends Page
{
    public function __construct(
        private RecordMenus $menus,
        private AgentDirectory $agents,
        private CommentResolver $comments,
    ) {}

    /**
     * Each closure reads what one tab shows, only when that tab is chosen.
     *
     * @param  Closure(): bool  $isPublic  whether the document is shared publicly
     * @param  Closure(): CommentList  $comments
     * @param  Closure(): RecordReadsData  $reads
     * @param  Closure(): list<RecordCard>  $links
     * @param  Closure(): RecordInspection  $inspection
     * @param  Closure(): list<RevisionCard>  $revisions
     */
    public function of(
        DocumentView $document,
        DraftState $editing,
        string $tab,
        Closure $isPublic,
        Closure $comments,
        Closure $reads,
        Closure $links,
        Closure $inspection,
        Closure $revisions,
    ): Component {
        $number = (int) $document->number;
        $label = "doc {$number}";

        $feedback = DocumentFeedbackPartData::from([
            'recipients' => array_map(
                fn (HomeAgent $agent) => new DocumentRecipientData($agent->agentId, $agent->name),
                $this->agents->visible(),
            ),
            'address' => route('documents.ask-feedback', ['document' => $number], false),
        ]);

        return DetailPage::build()->title($document->title)->finish()
            ->above(LayoutText::build()
                ->key('label')
                ->text("Doc {$number} · revision {$document->revision}")
                ->style(TextStyle::Muted)
                ->finish())
            ->summarising($document->abstract)
            ->withActions(LayoutMenu::from([
                'key' => 'actions',
                'menu' => $this->menus->onRecord(DocumentsDomain::DOCUMENT_ACTIONS, (string) $number),
            ]))
            ->withStanding(...$this->feedbackOf($feedback), ...$this->editingOf($document, $editing))
            ->withTabs(
                PublicationTab::deferred(
                    'text',
                    'Text',
                    fn () => $this->textOf($document, $label, $feedback, $isPublic(), $comments(), $reads()),
                ),
                PublicationTab::deferred('history', 'History', fn () => $this->historyOf($number, $revisions())),
                PublicationTab::deferred('links', 'Links', fn () => RecordLinks::from([
                    'key' => 'links',
                    'props' => RecordLinksPartData::from(['source' => $label, 'links' => $links()]),
                ])),
                PublicationTab::deferred(
                    'details',
                    'Details',
                    fn () => $this->detailsOf($document, $editing, $label, $inspection()),
                ),
            )
            ->part($tab);
    }

    private function textOf(
        DocumentView $document,
        string $label,
        DocumentFeedbackPartData $feedback,
        bool $isPublic,
        CommentList $commentList,
        RecordReadsData $reads,
    ): Component {
        $parts = [];

        if ($isPublic) {
            $parts[] = LayoutNotice::build()
                ->key('public')
                ->style(NoticeStyle::Neutral)
                ->title('This document is shared publicly: a comment you leave here will be public.')
                ->finish();
        }

        $lines = DocumentCommentsPartData::of(
            $document->revision,
            $label,
            $this->comments->commentAddress(),
            $document->body,
            $commentList,
            $feedback->recipients,
            $feedback->address,
        );

        $parts[] = DocumentComments::from(['key' => 'lines', 'props' => $lines]);

        $comments = RecordCommentsPartData::from([
            'comments' => $commentList,
            'target' => $label,
            'reads' => $reads,
            'version' => $document->revision,
        ]);

        $parts[] = RecordComments::from(['key' => 'comments', 'props' => $comments]);

        return LayoutBox::build()->key('text')->style(BoxStyle::Stack)->children(...$parts)->finish();
    }

    /**
     * Ask for feedback, while there is an agent to ask.
     *
     * @return list<Component>
     */
    private function feedbackOf(DocumentFeedbackPartData $feedback): array
    {
        if ($feedback->recipients === []) {
            return [];
        }

        return [DocumentFeedback::from(['key' => 'feedback', 'props' => $feedback])];
    }

    /**
     * What the viewer may do with the draft: edit their own in the native editor, recover someone else's they may
     * recover, or see who else edits it; while nobody holds it, Edit in the actions menu opens it.
     *
     * @return list<Component>
     */
    private function editingOf(DocumentView $document, DraftState $editing): array
    {
        if ($editing->status === EditingStatus::HeldByViewer && ! $editing->draft instanceof Optional) {
            $editor = DraftEditorPartData::from(['number' => $document->number, 'draft' => $editing->draft]);

            return [DraftEditor::from(['key' => 'editing', 'props' => $editor])];
        }

        if ($editing->status === EditingStatus::Held && ! $editing->held instanceof Optional) {
            $recovery = RecoverDraftPartData::from([
                'number' => $document->number,
                'holder' => $this->holderOf($editing),
                'held' => $editing->held,
            ]);

            return [RecoverForm::from(['key' => 'editing', 'props' => $recovery])];
        }

        if ($editing->status === EditingStatus::Held) {
            return [LayoutNotice::build()
                ->key('editing')
                ->style(NoticeStyle::Neutral)
                ->title("{$this->holderOf($editing)} is editing this document.")
                ->finish()];
        }

        return [];
    }

    /**
     * The document's editing and attention, its settlements, the Settle form while it is active, sent with the
     * revision on screen to the registered settle route, and Share.
     */
    private function detailsOf(
        DocumentView $document,
        DraftState $editing,
        string $label,
        RecordInspection $inspection,
    ): Component {
        $settlements = array_map(
            fn (SettlementCard $settlement) => LayoutRowData::build()
                ->key($settlement->settledAt)
                ->label("Settled {$settlement->settledAt} by {$settlement->actorType} {$settlement->actorId}")
                ->value($settlement->reason)
                ->finish(),
            $inspection->settlements,
        );

        $parts = [
            LayoutCollection::build()
                ->key('facts')
                ->style(CollectionStyle::Facts)
                ->rows(
                    [
                        LayoutRowData::build()
                            ->key('editing')
                            ->label('Editing')
                            ->value($editing->status->word($this->holderOf($editing)))
                            ->finish(),
                        LayoutRowData::build()
                            ->key('attention')
                            ->label('Attention')
                            ->value($document->attention->value)
                            ->finish(),
                    ],
                )
                ->finish(),
        ];

        if ($settlements !== []) {
            $parts[] = LayoutCollection::build()
                ->key('settlements')
                ->style(CollectionStyle::List)
                ->rows($settlements)
                ->finish();
        }

        if ($document->attention === AttentionStatus::Active) {
            $parts[] = LayoutForm::build()
                ->key('settle')
                ->form(
                    LayoutFormData::build()
                        ->method(ActionMethod::Post)
                        ->href(route('documents.settle-document', ['document' => $document->number], false))
                        ->fixed(['revision' => (int) $document->revision])
                        ->finish(),
                )
                ->style(FormStyle::Inline)
                ->children(
                    LayoutField::build()
                        ->key('reason')
                        ->label('Reason')
                        ->field(LayoutFieldData::build()->name('reason')->finish())
                        ->style(FieldStyle::Text)
                        ->finish(),
                    LayoutAction::build()
                        ->key('send')
                        ->label('Settle')
                        ->action(LayoutActionData::build()->submits(true)->finish())
                        ->finish(),
                )
                ->finish();
        }

        $share = RecordSharePartData::from(['reference' => $label]);

        $parts[] = RecordShare::from(['key' => 'share', 'props' => $share]);

        return LayoutBox::build()->key('details')->style(BoxStyle::Stack)->children(...$parts)->finish();
    }

    /**
     * @param  list<RevisionCard>  $revisions
     */
    private function historyOf(int $number, array $revisions): Component
    {
        return LayoutCollection::build()
            ->key('history')
            ->style(CollectionStyle::List)
            ->rows(
                array_map(
                    fn (RevisionCard $revision) => LayoutRowData::build()
                        ->key($revision->number)
                        ->label("revision {$revision->number}")
                        ->value($revision->title)
                        ->detail($revision->closedAt)
                        ->href("/documents/docs/{$number}/revisions/{$revision->number}")
                        ->finish(),
                    $revisions,
                ),
            )
            ->finish();
    }

    private function holderOf(DraftState $editing): string
    {
        if ($editing->holder instanceof Optional) {
            return 'someone else';
        }

        return $editing->holder;
    }
}
