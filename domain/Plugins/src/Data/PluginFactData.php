<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Support\Str;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One fact about a release or a check, such as its commit, with its lines as plain text.
 */
#[TypeScript]
final class PluginFactData extends JournalData
{
    /**
     * How many characters of a commit name it among others.
     */
    private const int SHORT_COMMIT_LENGTH = 7;

    /**
     * @param  string  $label
     * @param  list<string>  $lines
     */
    public function __construct(public readonly string $label, public readonly array $lines) {}

    /**
     * The fact when it has any line, in a list to join with others.
     *
     * @param  string  $label
     * @param  iterable<string>  $lines
     * @return list<self>
     */
    public static function listOf(string $label, iterable $lines): array
    {
        $kept = [...$lines];

        if ($kept === []) {
            return [];
        }

        return [new self($label, array_values($kept))];
    }

    /**
     * What the run checked and who started it.
     *
     * @param  PluginCheckRun  $run
     * @param  string  $checkout  whose checkout it was
     * @param  string  $starter  who started it, and how
     * @return list<self>
     */
    public static function listOfRun(PluginCheckRun $run, string $checkout, string $starter): array
    {
        $commit = Option::fromValue($run->head)
            ->map(Str::substr(?, 0, self::SHORT_COMMIT_LENGTH));

        return [
            ...self::listOf(__('plugins.facts.checkout'), [$checkout]),
            ...self::listOf(__('plugins.facts.started_from'), $commit),
            ...self::listOf(__('plugins.facts.started_by'), [$starter]),
            ...self::listOf(__('plugins.facts.reach'), [$run->reach->label()]),
            ...self::listOf(__('plugins.facts.languages'), $run->coverage->languageLines()),
            ...self::listOf(__('plugins.facts.release'), [$run->release->version]),
        ];
    }
}
