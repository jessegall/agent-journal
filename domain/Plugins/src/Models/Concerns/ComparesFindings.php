<?php

declare(strict_types=1);

namespace Domain\Plugins\Models\Concerns;

use App\Engine\Options\Option;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;

/**
 * Counts which findings of a check run are new and how many are gone since the last check of the same kind that read the
 * same files with the same rules. What it finds stays with the findings, so it holds after the run before it was removed.
 */
trait ComparesFindings
{
    /**
     * Whether the run was compared with an earlier one, so its new and gone findings mean something.
     */
    public function isCompared(): bool
    {
        return $this->gone !== null;
    }

    /**
     * Marks each finding as new or known and counts those that are gone, by rule. Without an earlier run of the scope
     * nothing is marked.
     */
    private function compareWithin(string $scope): void
    {
        foreach ($this->previousRunWithin($scope) as $previous) {
            $known = $previous->findings()->select('identity');
            $found = $this->findings()->select('identity');

            $this->findings()->whereNotIn('identity', clone $known)->update(['is_new' => true]);
            $this->findings()->whereIn('identity', $known)->update(['is_new' => false]);

            $gone = $previous->findings()
                ->whereNotIn('identity', $found)
                ->toBase()
                ->select('rule')
                ->selectRaw('count(*) as findings')
                ->groupBy('rule')
                ->pluck('findings', 'rule');

            self::queryUnder(Plugin::query())->whereKey($this->id)->update([
                'gone' => $gone->toJson(JSON_FORCE_OBJECT),
            ]);
        }
    }

    /**
     * The newest run before this one that ran the same check in the same folder and read the same scope.
     *
     * @param  string  $scope
     * @return Option<PluginCheckRun>
     */
    private function previousRunWithin(string $scope): Option
    {
        return self::queryUnder(Plugin::query())
            ->forWorkingFolder($this->workingFolder())
            ->where('plugin_id', $this->plugin_id)
            ->where('check_key', $this->check_key)
            ->where('checkout_scope', $this->checkout_scope)
            ->where('scope', $scope)
            ->where('id', '<', $this->id)
            ->newestFirst()
            ->option();
    }

    /**
     * What each finding is known by in another run: its rule, its file, its text and which of equal ones it is. The line
     * is left out, as it moves with every change above it.
     *
     * @param  list<array{rule: string, path: string, line: int, text?: string}>  $findings
     * @return list<string>
     */
    private static function identitiesOf(array $findings): array
    {
        $seen = [];
        $identities = [];

        foreach ($findings as $finding) {
            $text = trim($finding['text'] ?? '');

            $words = json_encode(
                [$finding['rule'], $finding['path'], $text],
                JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR,
            );

            $seen[$words] = ($seen[$words] ?? 0) + 1;

            $identities[] = hash('sha256', "{$words} {$seen[$words]}");
        }

        return $identities;
    }
}
