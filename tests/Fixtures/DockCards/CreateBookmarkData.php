<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The title of a new bookmark, and the note beside it when it has one.
 */
final class CreateBookmarkData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $note
     */
    public function __construct(public readonly string $title, public readonly Option $note = new None()) {}
}
