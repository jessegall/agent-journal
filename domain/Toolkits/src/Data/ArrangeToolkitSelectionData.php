<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * The order a person gave the toolkits of an image, from the top down.
 */
final class ArrangeToolkitSelectionData extends JournalData
{
    /**
     * @param  list<string>  $arrangement  the keys of the toolkits
     */
    public function __construct(
        #[Present, Max(200)]
        public readonly array $arrangement,
    ) {}
}
