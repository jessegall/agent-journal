<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The link to an extension, and the version to look at when it is not the newest.
 */
final class FetchExtensionData extends JournalData
{
    /**
     * @param  string  $link
     * @param  Option<string>  $version  a tag, or a commit in full
     * @param  Option<string>  $asked  the id the page gives this look, by which it knows the answer to it
     * @param  Option<string>  $account  the account the user picked to read with
     */
    public function __construct(
        public readonly string $link,
        public readonly Option $version = new None(),
        public readonly Option $asked = new None(),
        public readonly Option $account = new None(),
    ) {}
}
