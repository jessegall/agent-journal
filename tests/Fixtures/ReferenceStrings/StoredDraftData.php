<?php

declare(strict_types=1);

namespace Tests\Fixtures\ReferenceStrings;

use App\Engine\Data\JournalData;

/**
 * A stored draft, which keeps the key of its dialog and is sent to no page.
 */
final class StoredDraftData extends JournalData
{
    public function __construct(public readonly string $dialog) {}
}
