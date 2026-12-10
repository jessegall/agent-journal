<?php

declare(strict_types=1);

namespace Domain\Documents\Enums;

use App\Engine\Domains\Concerns\EndsOnce;

/**
 * Where a document stands.
 */
enum DocumentStatus: string
{
    use EndsOnce;

    case Open = 'open';
    case Settled = 'settled';

    /**
     * Whether the document has ended.
     */
    public function isEnded(): bool
    {
        return false;
    }
}
