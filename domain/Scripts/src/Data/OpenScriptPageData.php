<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Filled;

/**
 * The address of the page a script opens for the user.
 */
final class OpenScriptPageData extends JournalData
{
    public function __construct(
        #[Filled]
        public readonly string $address,
    ) {}
}
