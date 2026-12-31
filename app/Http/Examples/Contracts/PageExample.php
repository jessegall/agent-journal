<?php

declare(strict_types=1);

namespace App\Http\Examples\Contracts;

use App\Engine\Options\Option;
use App\Http\Data\RecordActionsData;
use App\Http\Pages\PageObject;

/**
 * The made-up content of a page, which shows what the page looks like once it is used. It reads and saves nothing, and
 * its class names the page with ExampleOf.
 */
interface PageExample
{
    /**
     * The values of the page by the names of its properties, with the record of the key open; none for the page alone.
     *
     * @param  PageObject  $page
     * @param  Option<string>  $opened
     * @return array<string, mixed>
     */
    public function values(PageObject $page, Option $opened): array;

    /**
     * What the menu of the made-up record offers; none for a key the example does not have.
     *
     * @param  string  $key
     * @return Option<RecordActionsData>
     */
    public function actionsOf(string $key): Option;

    /**
     * The page whose values the example gives while a record is open; none for an example whose records do not open.
     *
     * @return Option<class-string<PageObject>>
     */
    public function openedPage(): Option;

    /**
     * The keys of the records that open.
     *
     * @return list<string>
     */
    public function openedKeys(): array;
}
