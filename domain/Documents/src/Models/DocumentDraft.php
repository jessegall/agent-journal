<?php

declare(strict_types=1);

namespace Domain\Documents\Models;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\JournalModel;
use App\Models\Support\LinkCondition;
use App\Records\RecordMetadata;
use App\Support\MarkdownText;
use Carbon\CarbonImmutable;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Data\DraftView;
use Domain\Documents\Dtos\DraftBase;
use Domain\Documents\Events\DocumentDraftSaved;
use Domain\Documents\Events\DocumentOpened;
use Domain\Documents\Models\Concerns\HasPublicationText;
use Domain\Documents\Resources\DocumentDraftResource;
use Domain\Documents\Support\DraftText;
use Domain\Documents\Support\RecordViewFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $document_id
 * @property string $token
 * @property string $author_type
 * @property string $author_id
 * @property int $base_revision_number
 * @property int $version
 * @property string $title
 * @property string $abstract
 * @property string $body
 * @property CarbonImmutable $opened_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Document $document
 * @property-read DraftBase $draft_base
 * @property-read non-falsy-string $holder_label
 * @property-read PublicationText $publication_text
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
final class DocumentDraft extends JournalModel
{
    use HasPublicationText;
    use Linkable;

    protected $attributes = ['version' => 1];

    protected function casts(): array
    {
        return [
            'base_revision_number' => 'integer',
            'version' => 'integer',
            'opened_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Opens the draft of a locked document for this editor, starting from its current revision.
     */
    public static function create(Document $document, DocumentRevision $baseRevision, ActorReference $editor): self
    {
        $draft = new self();
        $draft->setOpening($document, $baseRevision, $editor);

        $draft->saveAndAssert();
        $draft->raise(new DocumentOpened($document->id, $document->number, $draft->id, $editor, 1));

        return $draft;
    }

    // ----------[ Mutations ]----------

    /**
     * Saves new text and counts the save in the version.
     */
    public function saveText(DraftText $text): void
    {
        $this->title = $text->title;
        $this->abstract = $text->abstract;
        $this->body = $text->body->text;
        $this->version++;
        $this->saveAndAssert();
        $this->raise(new DocumentDraftSaved($this->document_id, $this->version, $this->id));
    }

    // ----------[ Predicates ]----------

    public function isEditedBy(ActorReference $editor): bool
    {
        return $this->author_type === $editor->type && $this->author_id === $editor->id;
    }

    /**
     * Whether the editor edits this draft: it holds it, and when the call is bound to a start profile, the draft was
     * opened in that call's session.
     *
     * @param  Option<string>  $profileSessionId
     */
    public function isEditingIn(ActorReference $editor, Option $profileSessionId): bool
    {
        if (! $this->isEditedBy($editor)) {
            return false;
        }

        return $profileSessionId->map($this->isFromSession(...))->getOrElse(true);
    }

    public function isAtVersion(int $version): bool
    {
        return $this->version === $version;
    }

    public function hasChangesFrom(DocumentRevision $baseRevision): bool
    {
        return $this->title !== $baseRevision->title
            || $this->abstract !== $baseRevision->abstract
            || $this->body !== $baseRevision->body;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): DocumentDraftResource
    {
        return DocumentDraftResource::from($this);
    }

    public function view(Document $document): DraftView
    {
        return RecordViewFactory::draftView($this, $document);
    }

    public function reference(Document $document): DraftReference
    {
        $documentResource = $document->asResource();

        $outline = MarkdownText::workingBody($this->body)->outline();

        return new DraftReference(
            $documentResource->id,
            $documentResource->number,
            $this->token,
            $this->version,
            $this->base_revision_number,
            $outline,
        );
    }

    // ----------[ Accessors ]----------

    /**
     * Who holds the draft, as others see it: never its text.
     *
     * @return Attribute<non-falsy-string, never>
     */
    protected function holderLabel(): Attribute
    {
        return Accessor::get(fn () => "{$this->author_type} {$this->author_id}");
    }

    /** @return Attribute<DraftBase, never> */
    protected function draftBase(): Attribute
    {
        return Accessor::get(fn () => new DraftBase(
            $this->document_id,
            $this->base_revision_number,
        ));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Document, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    // ----------[ Internals ]----------

    private function setOpening(Document $document, DocumentRevision $baseRevision, ActorReference $editor): void
    {
        $this->document_id = $document->id;
        $this->token = Str::random(40);
        $this->author_type = $editor->type;
        $this->author_id = $editor->id;
        $this->base_revision_number = $baseRevision->number;
        $this->title = $baseRevision->title;
        $this->abstract = $baseRevision->abstract;
        $this->body = $baseRevision->body;
        $this->opened_at = CarbonImmutable::now();
    }

    // ----------[ Scopes ]----------

    /**
     * The records with their document loaded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function loadingDocument(Builder $query): void
    {
        $query->with('document');
    }

    /**
     * The draft an agent holds, which closes when the agent's session ends.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function heldByAgent(Builder $query, string $agentId): void
    {
        $query->where('author_type', Agent::storedType())->where('author_id', $agentId);
    }

    /**
     * The rows of the given token.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withToken(Builder $query, string $token): void
    {
        $query->where('token', $token);
    }

    /**
     * The rows of the given document.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofDocument(Builder $query, string $documentId): void
    {
        $query->where('document_id', $documentId);
    }

    /**
     * The rows of the given author.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAuthor(Builder $query, string $authorId): void
    {
        $query->where('author_id', $authorId);
    }

    /**
     * The rows of the given author type.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withAuthorType(Builder $query, string $authorType): void
    {
        $query->where('author_type', $authorType);
    }

    private function isFromSession(string $sessionId): bool
    {
        $draft = $this->newQuery()->whereKey($this->getKey());

        return LinkCondition::linkedTo($draft, AgentSession::linkType(), $sessionId)->exists();
    }
}
