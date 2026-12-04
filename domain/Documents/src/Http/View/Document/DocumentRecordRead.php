<?php

declare(strict_types=1);

namespace Domain\Documents\Http\View\Document;

use App\Http\Navigation\Contracts\RecordMenus;
use App\Records\Contracts\RecordRepository;
use App\Records\Pages\Data\RecordCard;
use App\Sessions\Contracts\AgentDirectory;
use App\Sharing\Contracts\ShareStatusQuery;
use App\Support\HomeAgent;
use App\Support\RecordReference;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Data\RecordCommentsPartData;
use Domain\Documents\Contracts\Documents\DocumentRepository;
use Domain\Documents\Contracts\Drafts\DraftRepository;
use Domain\Documents\Data\DocumentCommentsPartData;
use Domain\Documents\Data\DocumentFeedbackPartData;
use Domain\Documents\Data\DocumentRecipientData;
use Domain\Documents\Data\DocumentView;
use Domain\Documents\Data\RecordInspection;
use Domain\Documents\Data\RevisionCard;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Http\Requests\RecordPageRequest;
use Domain\Documents\Support\RecordPageQuery;
use Spatie\LaravelData\Optional;

/**
 * One document read for its own page: the document, its draft, actions and feedback recipients, and only the tab the
 * page was opened at, its text with comments, its history, its links or its details.
 */
final readonly class DocumentRecordRead
{
    public function __construct(
        private DocumentRepository $documents,
        private DraftRepository $drafts,
        private CommentRepository $comments,
        private RecordRepository $records,
        private ShareStatusQuery $shares,
        private RecordPageQuery $reads,
        private RecordMenus $menus,
        private AgentDirectory $agents,
    ) {}

    public function read(RecordPageRequest $input): DocumentRecordView
    {
        $number = $input->documentNumber();
        $document = $this->documents->show($number);
        $tab = $input->chosenTab('text');
        $feedback = $this->feedbackOf($number);

        $editing = $this->drafts->stateOf($number);
        $actions = $this->menus->onRecord(DocumentsDomain::DOCUMENT_ACTIONS, (string) $number);

        $shownText = $this->shownText($tab, $document, $input, $feedback);
        $shownHistory = $this->shownHistory($tab, $number);
        $shownLinks = $this->shownLinks($tab, $number);
        $shownDetails = $this->shownDetails($tab, $number);

        return new DocumentRecordView(
            $document,
            $editing,
            $actions,
            $feedback,
            $tab,
            $shownText,
            $shownHistory,
            $shownLinks,
            $shownDetails,
        );
    }

    private function feedbackOf(int $number): DocumentFeedbackPartData
    {
        return DocumentFeedbackPartData::from([
            'recipients' => array_map(
                fn (HomeAgent $agent) => new DocumentRecipientData($agent->agentId, $agent->name),
                $this->agents->visible(),
            ),
            'address' => route('documents.ask-feedback', ['document' => $number], false),
        ]);
    }

    private function textOf(
        DocumentView $document,
        RecordPageRequest $input,
        DocumentFeedbackPartData $feedback,
    ): DocumentTextView {
        $identity = $this->records->identify(RecordReference::of('doc', (int) $document->number));
        $label = "doc {$document->number}";
        $comments = $this->comments->list($identity, $input->commentsPage());

        $isPublic = $this->shares->isPubliclyShared($identity);

        $documentCommentsPartData = DocumentCommentsPartData::of(
            $document->revision,
            $label,
            $this->comments->commentAddress(),
            $document->body,
            $comments,
            $feedback->recipients,
            $feedback->address,
        );

        $recordCommentsPartData = RecordCommentsPartData::from([
            'comments' => $comments,
            'target' => $label,
            'reads' => $this->reads->of($identity),
            'version' => $document->revision,
        ]);

        return new DocumentTextView(
            $isPublic,
            $documentCommentsPartData,
            $recordCommentsPartData,
        );
    }

    private function shownText(
        string $tab,
        DocumentView $document,
        RecordPageRequest $input,
        DocumentFeedbackPartData $feedback,
    ): DocumentTextView|Optional {
        if ($tab !== 'text') {
            return Optional::create();
        }

        return $this->textOf($document, $input, $feedback);
    }

    /**
     * @return list<RevisionCard>|null
     */
    private function shownHistory(string $tab, int $number): array|null
    {
        if ($tab !== 'history') {
            return null;
        }

        return $this->documents->revisions($number, 1);
    }

    /**
     * @return list<RecordCard>|null
     */
    private function shownLinks(string $tab, int $number): array|null
    {
        if ($tab !== 'links') {
            return null;
        }

        return $this->documents->links($number);
    }

    private function shownDetails(string $tab, int $number): RecordInspection|Optional
    {
        if ($tab !== 'details') {
            return Optional::create();
        }

        return $this->documents->inspect($number);
    }
}
