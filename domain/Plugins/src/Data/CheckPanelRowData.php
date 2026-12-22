<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;

/**
 * One line of a result panel, as plain text: a label, such as a rule, and its detail, such as a place in a file.
 */
final class CheckPanelRowData extends JournalData
{
    public function __construct(public readonly string $label, public readonly string $detail) {}
}
