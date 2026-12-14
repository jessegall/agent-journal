<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Filled;

/**
 * The text that was removed, by the key its source gives it: a piece of instructions by its own key, a file by its path.
 */
final class CreateRemovedTextData extends JournalData
{
    public function __construct(
        #[Filled]
        public readonly string $key,
    ) {}
}
