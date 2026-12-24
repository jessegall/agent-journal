<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\Option;
use Domain\Plugins\Dto\RuleBook;
use Domain\Plugins\Dto\RuleSkill;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginFinding;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Writes what an agent needs to repair findings: for each rule what it means, how it is repaired and the skill that
 * teaches it, and then the files with their lines.
 */
final readonly class FindingBriefWriter
{
    /**
     * The most files named for one rule; the agent reads the others with its tool.
     */
    private const int FILES_NAMED = 100;

    /**
     * The most characters of a title.
     */
    private const int TITLE_LENGTH = 200;

    public function __construct(private RuleBookReader $books) {}

    /**
     * The title of the task for one file of several.
     */
    public function titleOf(string $title, string $path): string
    {
        $file = ' · '.basename($path);

        return Str::limit($title, self::TITLE_LENGTH - mb_strlen($file), '').$file;
    }

    /**
     * The brief of the findings of the run.
     *
     * @param  PluginCheckRun  $run
     * @param  Collection<int, PluginFinding>  $findings
     * @return string
     */
    public function briefOf(PluginCheckRun $run, Collection $findings): string
    {
        $book = $this->books->bookOf($run->release);

        $rules = $findings->groupBy('rule')
            ->map(fn (Collection $ofRule, string $code): string => $this->ruleText($run, $book, $code, $ofRule));

        $source = __('plugins.prompts.findings.source', [
            'plugin' => $run->plugin_id,
            'run' => $run->id,
        ]);

        return $rules->push($source)->implode("\n\n");
    }

    /**
     * One rule with how it is repaired and where it was broken.
     *
     * @param  PluginCheckRun  $run
     * @param  RuleBook  $book
     * @param  string  $code
     * @param  Collection<int, PluginFinding>  $findings
     * @return string
     */
    private function ruleText(PluginCheckRun $run, RuleBook $book, string $code, Collection $findings): string
    {
        $rule = $book->ruleOf($code);
        $files = $findings->groupBy('path');

        $skill = $rule->skill->map(static fn (RuleSkill $skill): string => __('plugins.prompts.findings.skill', [
            'skill' => $skill->key,
        ]));

        $named = $files->take(self::FILES_NAMED)->map(self::lineOf(...))->values();
        $more = $files->count() - self::FILES_NAMED;

        $rest = Option::when($more > 0, static fn (): string => trans_choice('plugins.prompts.findings.more', $more, [
            'rule' => $code,
        ]));

        $explanation = implode("\n", ["## {$rule->name}", ...$rule->meaning, ...$rule->repair, ...$skill]);

        return "{$explanation}\n\n".implode("\n", [...$named, ...$rest]);
    }

    /**
     * One file with the lines the findings are on.
     *
     * @param  Collection<int, PluginFinding>  $findings
     * @param  string  $path
     * @return string
     */
    private static function lineOf(Collection $findings, string $path): string
    {
        $lines = $findings->pluck('line')->unique()->implode(', ');

        return "- `{$path}`: {$lines}";
    }
}
