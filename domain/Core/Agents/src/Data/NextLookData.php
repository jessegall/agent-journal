<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * When a dropped agent is looked at again.
 */
final class NextLookData extends JournalData
{
    /**
     * @param  Option<string>  $dueAt
     */
    public function __construct(public readonly Option $dueAt) {}
}
