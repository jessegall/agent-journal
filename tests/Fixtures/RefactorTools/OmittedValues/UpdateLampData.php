<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OmittedValues;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The values a command changes a lamp with.
 */
final class UpdateLampData extends JournalData
{
    /**
     * @param  Option<string>  $shade
     * @param  bool  $isLit
     */
    public function __construct(
        public readonly Option $shade = new None(),
        public readonly bool $isLit = false,
    ) {}
}
