<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\Core\Agents\Contracts\SubagentReachRule;

/**
 * Reads whether a subagent may use paths outside its folder: only to read, only where a user allowed it, and never a
 * folder that holds keys or sign-ins.
 */
final readonly class SubagentReach
{
    /**
     * Names of folders and files that hold keys and sign-ins.
     */
    private const array PRIVATE_NAMES = [
        '.ssh',
        '.gnupg',
        '.aws',
        '.kube',
        '.docker',
        '.claude',
        '.claude.json',
        '.codex',
        '.netrc',
        '.git-credentials',
        'Keychains',
    ];

    public function __construct(private Journal $journal, private MainAgentReader $mainAgents) {}

    /**
     * Whether the subagent may read the paths, each as its shell line wrote it.
     *
     * @param  string  $actorId
     * @param  list<string>  $paths
     * @return bool
     */
    public function letsRead(string $actorId, array $paths): bool
    {
        if (array_any($paths, self::isPrivate(...))) {
            return false;
        }

        $mainActorId = $this->mainAgents->mainActorIdOf($actorId)->getOrElse($actorId);
        $rules = $this->journal->extensions()->implementing(SubagentReachRule::class)->make();

        return array_any(
            $rules,
            static fn (SubagentReachRule $rule): bool => $rule->letsSubagentsReadOutside($mainActorId),
        );
    }

    /**
     * Whether a part of the path is a private name, or a pattern that could stand for one.
     */
    private static function isPrivate(string $path): bool
    {
        return array_any(explode('/', $path), self::isPrivateName(...));
    }

    /**
     * Whether the name is a private one, or starts as a pattern.
     */
    private static function isPrivateName(string $name): bool
    {
        return in_array($name, self::PRIVATE_NAMES, true) || preg_match('/^\.?[*?\[{]/', $name) === 1;
    }
}
