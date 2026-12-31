<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What one domain of an extension says it is.
 */
final class ExtensionDomainData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $description
     */
    public function __construct(
        public readonly string $title,
        public readonly Option $description = new None(),
    ) {}
}
