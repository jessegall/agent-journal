<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Agents\Enums\AccessType;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Contracts\Drafts\DraftSource as DraftSourceContract;
use Domain\Documents\Data\DraftState;
use Domain\Documents\Data\DraftView;
use Domain\Documents\Enums\EditingStatus;
use Domain\Documents\Exceptions\DraftMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Resolvers\DocumentResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Access\Gate;

#[Scoped]
final readonly class DraftSource implements DraftSourceContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private RequestEditor $editors,
        private Gate $gate,

    ) {}

    public function current(int $documentNumber): DraftView
    {
        $document = $this->publishedWithDraft($documentNumber);

        $draft = $document->draft ?? throw DraftMissing::forDocument($documentNumber);

        if (! $draft->isEditingIn($this->editors->editor(), $this->editors->profileSessionId())) {
            throw DraftMissing::forDocument($documentNumber);
        }

        return $draft->view($document);
    }

    public function stateOf(int $documentNumber): DraftState
    {
        $document = $this->publishedWithDraft($documentNumber);

        $draft = $document->draft;

        if ($draft === null) {
            return DraftState::from(['status' => EditingStatus::Free]);
        }

        if (! $draft->isEditingIn($this->editors->editor(), $this->editors->profileSessionId())) {
            return $this->heldState($draft, $document);
        }

        return DraftState::from(['status' => EditingStatus::HeldByViewer, 'draft' => $draft->view($document)]);
    }

    /**
     * The state of a draft someone else holds: who holds it, and what an administrator may do about it.
     */
    private function heldState(DocumentDraft $draft, Document $document): DraftState
    {
        $held = [
            'status' => EditingStatus::Held,
            'holder' => $draft->holder_label,
        ];

        $canAdminister = $this->gate->allows(AccessType::AdministerDocuments->ability(), Document::class);

        return DraftState::from($this->stateFields($canAdminister, $held, $draft, $document));
    }

    /**
     * @param  array{status: EditingStatus::Held, holder: non-falsy-string}  $held
     * @return array{status: EditingStatus::Held, holder: non-falsy-string, held?: DraftView}
     */
    private function stateFields(bool $canAdminister, array $held, DocumentDraft $draft, Document $document): array
    {
        if (! $canAdminister) {
            return $held;
        }

        return [
            ...$held,
            'held' => $draft->view($document),
        ];
    }

    /**
     * The published document of the number, with its draft loaded.
     *
     * @throws DraftMissing when no published document has the number
     */
    private function publishedWithDraft(int $documentNumber): Document
    {
        $missing = DraftMissing::forDocument($documentNumber);
        $published = $this->document->publishedNumberedWithDraft($documentNumber)->refusing($missing);

        return $published->one()->resolve();
    }
}
