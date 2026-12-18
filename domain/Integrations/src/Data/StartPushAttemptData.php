<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;

/**
 * The digest of the one-time token a push container requests its login with.
 */
final class StartPushAttemptData extends JournalData
{
    public function __construct(public readonly string $tokenDigest) {}
}
