<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Domain\Documents\Enums\AttentionStatus;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\Report;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One document or report as a list shows it.
 *
 * @deprecated
 */
#[TypeScript]
final class PublicationCard extends Data
{
    /**
     * @param  string  $ownerKey  The project the record belongs to, or the Global key.
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $number,
        public readonly string $title,
        public readonly string $abstract,
        public readonly AttentionStatus $attention,
        public readonly string $ownerKey,
        public readonly string|Optional $excerpt = new Optional(),
        public readonly string|Optional $foundIn = new Optional(),
    ) {}

    /**
     * The line a list shows under the title: where a search found it and what it found, else its abstract.
     */
    public function summaryLine(): string
    {
        if ($this->hasSearchExcerpt()) {
            return "{$this->foundIn}: {$this->excerpt}";
        }

        return $this->abstract;
    }

    /**
     * @phpstan-assert-if-true =string $this->excerpt
     * @phpstan-assert-if-true =string $this->foundIn
     */
    private function hasSearchExcerpt(): bool
    {
        return is_string($this->excerpt) && is_string($this->foundIn);
    }

    /**
     * A document as a card: its current revision's title and abstract, and its attention.
     */
    public static function ofDocument(Document $document): self
    {
        $document->assertHasCurrentRevision();
        $documentResource = $document->asResource();
        $revision = $documentResource->currentRevision->resolve();

        return self::from([
            'id' => $documentResource->id,
            'number' => (string) $documentResource->number,
            'title' => $revision->title,
            'abstract' => $revision->abstract,
            'attention' => $documentResource->attention,
            'ownerKey' => $document->projectOwner()->key(),
        ]);
    }

    /**
     * A report as a card: its title, abstract and attention.
     */
    public static function ofReport(Report $report): self
    {
        $reportResource = $report->asResource();

        return self::from([
            'id' => $reportResource->id,
            'number' => (string) $reportResource->number,
            'title' => $reportResource->title,
            'abstract' => $reportResource->abstract,
            'attention' => $reportResource->attention,
            'ownerKey' => $report->projectOwner()->key(),
        ]);
    }
}
