<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Mcp\Tools\ReadToolDescriptionTool;

/**
 * Writes the notice that tools an agent loaded changed: what is different in each while that fits, and only the names of
 * the others.
 */
final class ChangedToolsPrompt
{
    /**
     * The most characters the notice spends on what changed.
     */
    private const int DETAIL_LIMIT = 1500;

    /**
     * The most tools it names without what changed in them.
     */
    private const int NAME_LIMIT = 30;

    /**
     * The notice about the tools.
     *
     * @param  array<string, list<string>>  $changes  the lines on each tool, by its name; none when they are not known
     * @return string
     */
    public static function of(array $changes): string
    {
        $details = self::detailsThatFit($changes);
        $unexplained = array_diff_key($changes, $details);
        $detailPrompts = self::detailPrompts($details);
        $namePrompts = self::namePrompts(array_keys($unexplained));

        return implode("\n", [...$detailPrompts, ...$namePrompts]);
    }

    /**
     * What changed in each tool, by its name, for as many tools as the limit allows.
     *
     * @param  array<string, list<string>>  $changes
     * @return array<string, string>
     */
    private static function detailsThatFit(array $changes): array
    {
        $details = [];
        $capacity = self::DETAIL_LIMIT;

        foreach (array_filter($changes) as $tool => $lines) {
            $detail = implode("\n  ", ["- {$tool}", ...$lines]);
            $length = mb_strlen($detail);

            if ($length <= $capacity) {
                $details[$tool] = $detail;

                $capacity -= $length;
            }
        }

        return $details;
    }

    /**
     * The line that gives what changed; none when no tool's changes fit.
     *
     * @param  array<string, string>  $details
     * @return list<string>
     */
    private static function detailPrompts(array $details): array
    {
        if ($details === []) {
            return [];
        }

        $changes = implode("\n", $details);

        return [__('agents.prompts.tools_changed', ['changes' => $changes])];
    }

    /**
     * The line that names the tools whose changes are not given; none when those of every tool are.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    private static function namePrompts(array $names): array
    {
        if ($names === []) {
            return [];
        }

        $left = count($names) - self::NAME_LIMIT;
        $key = $left > 0 ? 'agents.prompts.tools_changed_more' : 'agents.prompts.tools_changed_names';

        $line = __($key, [
            'names' => implode(', ', array_slice($names, 0, self::NAME_LIMIT)),
            'count' => $left,
            'tool' => ReadToolDescriptionTool::NAME,
        ]);

        return [$line];
    }
}
