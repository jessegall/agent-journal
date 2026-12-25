<?php

declare(strict_types=1);

namespace Domain\Books\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Books\Data\BookFactsData;
use Domain\Books\Data\BookWriterData;
use Illuminate\Support\Carbon;

/**
 * Builds a BookFactsData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class BookFactsDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = ['id', 'href', 'title', 'pageCount', 'writtenCount', 'writer', 'changedAt', 'menu'];

    /**
     * The builder with the id set.
     *
     * @param  string  $id
     * @return self
     */
    public function id(string $id): self
    {
        return $this->with('id', $id);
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
     * The builder with the title set.
     *
     * @param  string  $title
     * @return self
     */
    public function title(string $title): self
    {
        return $this->with('title', $title);
    }

    /**
     * The builder with the summary set.
     *
     * @param  Option<string>|string  $summary
     * @return self
     */
    public function summary(mixed $summary): self
    {
        return $this->with('summary', $summary);
    }

    /**
     * The builder with the page count set.
     *
     * @param  int  $pageCount
     * @return self
     */
    public function pageCount(int $pageCount): self
    {
        return $this->with('pageCount', $pageCount);
    }

    /**
     * The builder with the written count set.
     *
     * @param  int  $writtenCount
     * @return self
     */
    public function writtenCount(int $writtenCount): self
    {
        return $this->with('writtenCount', $writtenCount);
    }

    /**
     * The builder with the project set.
     *
     * @param  Option<string>|string  $project
     * @return self
     */
    public function project(mixed $project): self
    {
        return $this->with('project', $project);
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
     * The builder with the changed at set.
     *
     * @param  Carbon  $changedAt
     * @return self
     */
    public function changedAt(Carbon $changedAt): self
    {
        return $this->with('changedAt', $changedAt);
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
     * The BookFactsData of the values set; refused while a required value is missing.
     *
     * @return BookFactsData
     *
     * @throws BuildIncomplete
     */
    public function build(): BookFactsData
    {
        return $this->built(BookFactsData::class, self::REQUIRED);
    }
}
