<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\DriverStartOptions;

/**
 * The settings of one run of Codex, each under its name in Codex's own config.toml. Every driver of Codex starts with
 * them, as a file or in the request that opens its thread: Codex drops the option that set them one by one.
 */
final readonly class RunSettings
{
    /**
     * Has Codex read them from the profile journal-trust-folder writes. It stands before the command of Codex, as not
     * every command has the option.
     */
    public const array PROFILE_ARGUMENTS = ['--profile', 'journal'];

    /**
     * What has Codex give its reasoning in words, each as it comes. With its concurrent summaries on it passes on no word
     * of one until the whole part is there, and drops it when the reasoning went on meanwhile.
     */
    private const array WITH_THOUGHTS = [
        'model_reasoning_summary' => 'detailed',
        'features.concurrent_reasoning_summaries' => false,
    ];

    /**
     * What leaves out Codex's own native agents, plugins, apps and waiting, which the journal gives an agent itself.
     * Switching off features.multi_agent alone leaves the native agents of a model that brings its own.
     */
    private const array WITHOUT_OWN_PARTS = [
        'agents.enabled' => false,
        'features.plugins' => false,
        'features.remote_plugin' => false,
        'features.apps' => false,
        'features.sleep_tool' => false,
    ];

    /**
     * What leaves out every text and tool of Codex's own for one reply.
     */
    private const array ONLY_REPLY = [
        'web_search' => 'disabled',
        'skills.include_instructions' => false,
        'include_permissions_instructions' => false,
        'include_environment_context' => false,
        'include_apps_instructions' => false,
        'project_doc_max_bytes' => 0,
        'approval_policy' => 'never',
        'model_instructions_file' => Mount::PROMPT_FOLDER.'/instruction.md',
    ];

    /**
     * @param  array<string, string|int|bool>  $values
     */
    private function __construct(#[KeyedByName('the name of each Codex setting')]
        public array $values) {}

    /**
     * Those of an agent: a summary of its reasoning, which the chat shows as its thinking, and what its start asks for.
     */
    public static function ofStart(DriverStartOptions $start): self
    {
        return new self([
            ...self::WITH_THOUGHTS,
            ...self::WITHOUT_OWN_PARTS,
            ...self::effortOf($start),
            ...self::compactionOf($start),
            ...self::instructionsOf($start),
            ...self::toolsOf($start),
            ...self::webOf($start),
        ]);
    }

    /**
     * Those of a reply without tools or texts of its own.
     */
    public static function ofReply(DriverEffort $effort): self
    {
        return new self([
            ...self::ONLY_REPLY,
            'model_reasoning_effort' => $effort->key(),
        ]);
    }

    /**
     * The settings as the text of a config.toml.
     */
    public function toToml(): string
    {
        $lines = [];

        foreach ($this->values as $name => $value) {
            $written = json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            $lines[] = "{$name} = {$written}\n";
        }

        return implode($lines);
    }

    /**
     * How hard Codex reasons; none when the start leaves it to Codex.
     *
     * @param  DriverStartOptions  $start
     * @return array<string, string>
     */
    private static function effortOf(DriverStartOptions $start): array
    {
        return $start->effort
            ->map(static fn (DriverEffort $effort): array => ['model_reasoning_effort' => $effort->key()])
            ->getOrElse([]);
    }

    /**
     * After how many tokens Codex compacts its context; none when the start leaves it to Codex.
     *
     * @param  DriverStartOptions  $start
     * @return array<string, int>
     */
    private static function compactionOf(DriverStartOptions $start): array
    {
        if ($start->compactWindow === 0) {
            return [];
        }

        return ['model_auto_compact_token_limit' => $start->compactWindow];
    }

    /**
     * What leaves the project's own instruction files unread when the journal brings its instructions; none when it
     * brings none.
     *
     * @param  DriverStartOptions  $start
     * @return array<string, int>
     */
    private static function instructionsOf(DriverStartOptions $start): array
    {
        if ($start->instructionsFolder->isDefined()) {
            return ['project_doc_max_bytes' => 0];
        }

        return [];
    }

    /**
     * What switches both shells off for an agent whose folder is on another machine; none for any other.
     *
     * @param  DriverStartOptions  $start
     * @return array<string, bool>
     */
    private static function toolsOf(DriverStartOptions $start): array
    {
        if ($start->hasDriverTools) {
            return [];
        }

        return [
            'features.shell_tool' => false,
            'features.unified_exec' => false,
        ];
    }

    /**
     * What switches off the search with which Codex opens web pages; none for an agent that opens them.
     *
     * @param  DriverStartOptions  $start
     * @return array<string, string>
     */
    private static function webOf(DriverStartOptions $start): array
    {
        if ($start->hasWebTools) {
            return [];
        }

        return ['web_search' => 'disabled'];
    }
}
