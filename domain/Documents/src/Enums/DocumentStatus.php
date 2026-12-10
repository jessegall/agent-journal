<?php

declare(strict_types=1);

namespace Domain\Documents\Enums;

/**
 * Where a document stands.
 */
enum DocumentStatus: string
{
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
