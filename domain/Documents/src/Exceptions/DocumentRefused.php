<?php

declare(strict_types=1);

namespace Domain\Documents\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a document is refused.
 */
final class DocumentRefused extends DomainRefusal
{
    /**
     * The refusal for moving a document that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('document.ended', __('documents.refused.ended', [
            'number' => $number,
            'status' => $status,
        ]));
    }

    /**
     * The refusal for a chapter the document does not have.
     */
    public static function chapterMissing(int $number, string $chapter): self
    {
        return new self('document.chapter_missing', __('documents.refused.chapter_missing', [
            'number' => $number,
            'chapter' => $chapter,
        ]));
    }

    /**
     * The refusal for a revision the document does not have.
     */
    public static function revisionMissing(int $number, int $revision): self
    {
        return new self('document.revision_missing', __('documents.refused.revision_missing', [
            'number' => $number,
            'revision' => $revision,
        ]));
    }

    /**
     * The refusal for lines past the end of the document.
     */
    public static function linesMissing(int $number, int $lineCount): self
    {
        return new self('document.lines_missing', __('documents.refused.lines_missing', [
            'number' => $number,
            'count' => $lineCount,
        ]));
    }
}
