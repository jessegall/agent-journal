<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Data;

use App\Engine\Data\JournalData;

/**
 * What goes with an extension that is taken away.
 */
final class ExtensionRemovalData extends JournalData
{
    public function __construct(
        public readonly bool $deletesData,
        public readonly bool $backsUp,
    ) {}
}
