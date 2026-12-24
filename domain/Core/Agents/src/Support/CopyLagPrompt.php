<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Drivers\Data\CopyLagData;

/**
 * What an agent is told when its own copy of the project misses commits of the branch it was made from.
 */
final readonly class CopyLagPrompt
{
    /**
     * How many commits it misses, and which files both sides changed.
     */
    public static function of(CopyLagData $lag): string
    {
        $words = ['base' => $lag->base, 'files' => implode(', ', $lag->files)];
        $missed = trans_choice('agents.prompts.copy_behind', $lag->commits, $words);
        $advice = $lag->files === [] ? 'copy_behind_none' : 'copy_behind_files';

        return $missed.' '.__("agents.prompts.{$advice}", $words);
    }
}
