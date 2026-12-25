<?php

declare(strict_types=1);

namespace Domain\Books\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Books\Data\BookPageDeletionData;
use Domain\Books\Data\BookPageNewsData;
use Domain\Books\Data\BookPageStateData;
use Domain\Books\Data\BookWriterData;
use Domain\Books\Data\WriterChatData;
use Domain\Books\Enums\BookPagePanel;
use Domain\Books\Enums\BookPageStatus;

/**
 * Builds a BookPageStateData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class BookPageStateDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'status',
        'writer',
        'menu',
        'bookTitle',
        'bookHref',
        'readHref',
        'href',
        'commentsHref',
        'historyHref',
        'editHref',
    ];

    /**
     * The builder with the status set.
     *
     * @param  BookPageStatus  $status
     * @return self
     */
    public function status(BookPageStatus $status): self
    {
        return $this->with('status', $status);
    }

    /**
     * The builder with the writer set.
     *
     * @param  BookWriterData  $writer
     * @return self
     */
    public function writer(BookWriterData $writer): self
    {
        return $this->with('writer', $writer);
    }

    /**
     * The builder with the menu set.
     *
     * @param  MenuReferenceData  $menu
     * @return self
     */
    public function menu(MenuReferenceData $menu): self
    {
        return $this->with('menu', $menu);
    }

    /**
     * The builder with the book title set.
     *
     * @param  string  $bookTitle
     * @return self
     */
    public function bookTitle(string $bookTitle): self
    {
        return $this->with('bookTitle', $bookTitle);
    }

    /**
     * The builder with the book href set.
     *
     * @param  string  $bookHref
     * @return self
     */
    public function bookHref(string $bookHref): self
    {
        return $this->with('bookHref', $bookHref);
    }

    /**
     * The builder with the panel set.
     *
     * @param  Option<BookPagePanel>|BookPagePanel  $panel
     * @return self
     */
    public function panel(mixed $panel): self
    {
        return $this->with('panel', $panel);
    }

    /**
     * The builder with the deletion set.
     *
     * @param  Option<BookPageDeletionData>|BookPageDeletionData  $deletion
     * @return self
     */
    public function deletion(mixed $deletion): self
    {
        return $this->with('deletion', $deletion);
    }

    /**
     * The builder with the writer chat set.
     *
     * @param  Option<WriterChatData>|WriterChatData  $writerChat
     * @return self
     */
    public function writerChat(mixed $writerChat): self
    {
        return $this->with('writerChat', $writerChat);
    }

    /**
     * The builder with the news set.
     *
     * @param  Option<BookPageNewsData>|BookPageNewsData  $news
     * @return self
     */
    public function news(mixed $news): self
    {
        return $this->with('news', $news);
    }

    /**
     * The builder with the next new href set.
     *
     * @param  Option<string>|string  $nextNewHref
     * @return self
     */
    public function nextNewHref(mixed $nextNewHref): self
    {
        return $this->with('nextNewHref', $nextNewHref);
    }

    /**
     * The builder with the read href set.
     *
     * @param  string  $readHref
     * @return self
     */
    public function readHref(string $readHref): self
    {
        return $this->with('readHref', $readHref);
    }

    /**
     * The builder with the href set.
     *
     * @param  string  $href
     * @return self
     */
    public function href(string $href): self
    {
        return $this->with('href', $href);
    }

    /**
     * The builder with the comments href set.
     *
     * @param  Option<string>  $commentsHref
     * @return self
     */
    public function commentsHref(Option $commentsHref): self
    {
        return $this->with('commentsHref', $commentsHref);
    }

    /**
     * The builder with the history href set.
     *
     * @param  string  $historyHref
     * @return self
     */
    public function historyHref(string $historyHref): self
    {
        return $this->with('historyHref', $historyHref);
    }

    /**
     * The builder with the edit href set.
     *
     * @param  string  $editHref
     * @return self
     */
    public function editHref(string $editHref): self
    {
        return $this->with('editHref', $editHref);
    }

    /**
     * The BookPageStateData of the values set; refused while a required value is missing.
     *
     * @return BookPageStateData
     *
     * @throws BuildIncomplete
     */
    public function build(): BookPageStateData
    {
        return $this->built(BookPageStateData::class, self::REQUIRED);
    }
}
