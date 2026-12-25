<?php

declare(strict_types=1);

namespace Domain\Books\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a book is refused.
 */
final class BookRefused extends DomainRefusal
{
    /**
     * The refusal for a project that does not exist.
     */
    public static function projectGone(): self
    {
        return new self('book.project_gone', __('books.refused.project_gone'));
    }

    /**
     * The refusal for a page that stands in another book than the one that was named.
     */
    public static function pageElsewhere(string $title): self
    {
        return new self('book.page_elsewhere', __('books.refused.page_elsewhere', ['title' => $title]));
    }

    /**
     * The refusal for a place after a page that stands in another chapter.
     */
    public static function previousElsewhere(string $title): self
    {
        return new self('book.previous_elsewhere', __('books.refused.previous_elsewhere', ['title' => $title]));
    }

    /**
     * The refusal for a revision the page does not have.
     */
    public static function revisionMissing(string $title, int $revision): self
    {
        return new self('book.revision_missing', __('books.refused.revision_missing', [
            'title' => $title,
            'revision' => $revision,
        ]));
    }

    /**
     * The refusal for a page or a chapter to put back that the book never had.
     */
    public static function entryGone(): self
    {
        return new self('book.part_gone', __('books.refused.part_gone'));
    }
}
