<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The version of an agent's session as the page showed it, so a change made since is not forgotten unseen.
 */
final class SessionVersionData extends JournalData
{
    public function __construct(
        #[Min(1)]
        public readonly int $version,
    ) {}
}
