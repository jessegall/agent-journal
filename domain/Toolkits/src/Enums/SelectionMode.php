<?php

declare(strict_types=1);

namespace Domain\Toolkits\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a Save of a profile's kits does: apply the choice, keep it as a draft, drop the draft, or apply an earlier
 * choice again.
 */
enum SelectionMode: string
{
    use ComparesSelf;

    case Save = 'save';
    case Draft = 'draft';
    case Discard = 'discard';
    case Restore = 'restore';

    /**
     * Whether the mode applies a choice, which new starts then use.
     */
    public function isApplying(): bool
    {
        return $this->isOneOf(self::Save, self::Restore);
    }
}
