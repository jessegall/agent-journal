<?php

declare(strict_types=1);

namespace Domain\Screenshots\Data;

use App\Engine\Data\JournalData;

/**
 * What the browser program noted of a page it took a picture of.
 */
final class PageReportData extends JournalData
{
    /**
     * @param  int  $status
     * @param  bool  $isLoading
     * @param  bool  $isCut
     * @param  bool  $isElementMissing
     * @param  list<string>  $console
     * @param  list<string>  $unloaded
     * @param  bool  $isRefused  the address itself was refused or could not be reached
     * @param  bool  $isTooLarge  the page is wider than a picture may be
     */
    public function __construct(
        public readonly int $status = 0,
        public readonly bool $isLoading = false,
        public readonly bool $isCut = false,
        public readonly bool $isElementMissing = false,
        public readonly array $console = [],
        public readonly array $unloaded = [],
        public readonly bool $isRefused = false,
        public readonly bool $isTooLarge = false,
    ) {}
}
