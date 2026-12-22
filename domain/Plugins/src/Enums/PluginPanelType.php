<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The kinds of result panel the journal draws for a plugin's check, with its own components and words: the findings,
 * and what the check covered or skipped.
 */
enum PluginPanelType: string
{
    use ComparesSelf;

    case Findings = 'findings';
    case Coverage = 'coverage';
}
