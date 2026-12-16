<?php

declare(strict_types=1);

namespace App\Engine\Presence\Data;

use App\Engine\Data\JournalData;
use Illuminate\Support\Carbon;

/**
 * When an actor gave a sign.
 */
final class SignActorPresenceData extends JournalData
{
    public function __construct(
        public readonly Carbon $at,
    ) {}
}
