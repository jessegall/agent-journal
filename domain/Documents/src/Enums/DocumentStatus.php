<?php

declare(strict_types=1);

namespace Domain\Documents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Domains\Concerns\StaysEnded;
use App\Http\Enums\StateTone;

/**
 * The status of a document.
 */
enum DocumentStatus: string
{
    use ComparesSelf;
    use StaysEnded;

    case Open = 'open';
    case Settled = 'settled';

    /**
     * The word a document's reader names its status by.
     */
    public function label(): string
    {
        return match ($this) {
            self::Open => __('documents.status.label.open'),
            self::Settled => __('documents.status.label.settled'),
        };
    }

    /**
     * The tone a document's state badge shows in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Open => StateTone::Good,
            self::Settled => StateTone::Quiet,
        };
    }

    /**
     * Whether the document has ended.
     */
    public function isEnded(): bool
    {
        return false;
    }
}
