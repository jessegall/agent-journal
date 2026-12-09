<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use Domain\Documents\Data\CloseCard;
use Domain\Documents\Data\DockSuggestion;
use Domain\Documents\Data\DocumentView;
use Domain\Documents\Data\DraftView;
use Domain\Documents\Data\PublicationCard;
use Domain\Documents\Data\ReportView;
use Domain\Documents\Data\RevisionCard;
use Domain\Documents\Data\RevisionView;
use Domain\Documents\Data\SettlementCard;
use Domain\Documents\Dtos\Publication;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentClose;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Models\RecordSettlement;
use Domain\Documents\Models\Report;

/**
 * How each document record becomes the view, card or suggestion a page or dock shows; the one place that knows each
 * mapping, kept out of the exported Data classes.
 */
final readonly class RecordViewFactory
{
    /**
     * A document as its page shows it: its current revision's text, who made it and its attention.
     */
    public static function documentView(Document $document): DocumentView
    {
        $documentResource = $document->asResource();

        $document->assertHasCurrentRevision();
        $revision = $document->currentRevision->asResource();

        return new DocumentView(
            new Publication(
                $documentResource->id,
                (string) $documentResource->number,
                $revision->publicationText,
                $documentResource->creator,
                $documentResource->attention,
            ),
            (string) $revision->number,
            $documentResource->createdAt,
        );
    }

    /**
     * A revision with its text, marked historical when its document has a later one.
     */
    public static function revisionView(DocumentRevision $revision, Document $document): RevisionView
    {
        $revisionResource = $revision->asResource();
        $documentResource = $document->asResource();
        $document->assertHasCurrentRevision();
        $isHistorical = $document->currentRevision->number !== $revisionResource->number;

        return RevisionView::from([
            'documentNumber' => (string) $documentResource->number,
            'number' => (string) $revisionResource->number,
            'publicationText' => $revisionResource->publicationText,
            'authorType' => $revisionResource->authorType,
            'authorId' => $revisionResource->authorId,
            'closedAt' => $revisionResource->closedAt,
            'isHistorical' => $isHistorical,
        ]);
    }

    /**
     * A record's settlement as a card: who settled it, why and when.
     */
    public static function settlementCard(RecordSettlement $settlement): SettlementCard
    {
        $settlementResource = $settlement->asResource();

        return SettlementCard::from([
            'actorType' => $settlementResource->actorType,
            'actorId' => $settlementResource->actorId,
            'reason' => $settlementResource->reason,
            'revision' => $settlementResource->revisionNumber === null
                ? null
                : (string) $settlementResource->revisionNumber,
            'settledAt' => $settlementResource->settledAt,
        ]);
    }

    /**
     * A document's close as a card: why, by whom and what it published.
     */
    public static function closeCard(DocumentClose $close): CloseCard
    {
        $closeResource = $close->asResource();

        return CloseCard::from([
            'cause' => $closeResource->cause->value,
            'closerId' => $closeResource->closerId,
            'reason' => $closeResource->reason,
            'baseRevision' => (string) $closeResource->baseRevisionNumber,
            'resultRevision' => (string) $closeResource->resultRevisionNumber,
            'isPublished' => $closeResource->isPublished,
            'closedAt' => $closeResource->closedAt,
        ]);
    }

    /**
     * A document as a card: its current revision's title and abstract, and its attention.
     */
    public static function documentCard(Document $document): PublicationCard
    {
        $documentResource = $document->asResource();

        $document->assertHasCurrentRevision();
        $revision = $document->currentRevision->asResource();

        return PublicationCard::from([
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
    public static function reportCard(Report $report): PublicationCard
    {
        $reportResource = $report->asResource();

        return PublicationCard::from([
            'id' => $reportResource->id,
            'number' => (string) $reportResource->number,
            'title' => $reportResource->title,
            'abstract' => $reportResource->abstract,
            'attention' => $reportResource->attention,
            'ownerKey' => $report->projectOwner()->key(),
        ]);
    }

    /**
     * A document's draft as its writer sees it.
     */
    public static function draftView(DocumentDraft $draft, Document $document): DraftView
    {
        $draftResource = $draft->asResource();
        $documentResource = $document->asResource();

        return DraftView::from([
            'documentNumber' => (string) $documentResource->number,
            'token' => $draft->token,
            'version' => $draftResource->version,
            'baseRevisionNumber' => (string) $draftResource->baseRevisionNumber,
            'publicationText' => $draftResource->publicationText,
            'savedAt' => $draftResource->updatedAt,
        ]);
    }

    /**
     * A document's revision as a card.
     */
    public static function revisionCard(DocumentRevision $revision): RevisionCard
    {
        $revisionResource = $revision->asResource();

        return RevisionCard::from([
            'number' => (string) $revisionResource->number,
            'title' => $revisionResource->title,
            'authorType' => $revisionResource->authorType,
            'authorId' => $revisionResource->authorId,
            'closedAt' => $revisionResource->closedAt,
        ]);
    }

    /**
     * A document as a dock suggestion: its current revision's title and abstract, at its own page.
     */
    public static function documentSuggestion(Document $document): DockSuggestion
    {
        $documentResource = $document->asResource();

        $document->assertHasCurrentRevision();
        $revision = $document->currentRevision->asResource();

        return new DockSuggestion(
            'doc',
            (string) $documentResource->number,
            $revision->title,
            $revision->abstract,
            "/documents/docs/{$documentResource->number}",
        );
    }

    /**
     * A report as a dock suggestion: its title and abstract, at its own page.
     */
    public static function reportSuggestion(Report $report): DockSuggestion
    {
        $reportResource = $report->asResource();

        return new DockSuggestion(
            'report',
            (string) $reportResource->number,
            $reportResource->title,
            $reportResource->abstract,
            "/documents/reports/{$reportResource->number}",
        );
    }

    /**
     * A report as its page shows it: its text, who filed it and its attention.
     */
    public static function reportView(Report $report): ReportView
    {
        $reportResource = $report->asResource();

        return new ReportView(
            new Publication(
                $reportResource->id,
                (string) $reportResource->number,
                $reportResource->publicationText,
                $reportResource->creator,
                $reportResource->attention,
            ),
            $reportResource->filedAt,
        );
    }
}
