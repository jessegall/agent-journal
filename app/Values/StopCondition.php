<?php

declare(strict_types=1);

namespace App\Values;

use App\Agents\Enums\AccessType;
use App\Hosts\Values\LimitedRun;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One protected command whose exit must be zero before a subagent may finish: an absolute executable run with argv,
 * never a shell line, within its own time and output limits.
 */
#[MapName(SnakeCaseMapper::class)]
final class StopCondition extends Data
{
    public const string CLEAN_WORKTREE = 'clean-worktree';

    public const int DEFAULT_SECONDS = 10;

    public const int OUTPUT_BYTES = 65536;

    /**
     * @param  list<string>  $arguments
     * @param  list<AccessType>  $accessTypes
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $executable,
        public readonly array $arguments,
        public readonly array $accessTypes,
        public readonly string $directory,
        public readonly int $timeoutSeconds,
        public readonly int $outputBytes,
        public readonly string $guidance,
    ) {}

    /**
     * A hash of everything the host runs for this condition, so its results name the definition they ran.
     */
    public function definitionDigest(): string
    {
        return hash('sha256', json_encode([
            $this->key,
            $this->executable,
            $this->arguments,
            array_map(fn (AccessType $type) => $type->value, $this->accessTypes),
            $this->directory,
            $this->timeoutSeconds,
            $this->outputBytes,
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * The folder the condition runs in: its directory inside the workspace, which no step of it leaves.
     */
    public function folderIn(string $workspace): string
    {
        $segments = [];

        foreach (explode('/', $this->directory === 'workspace' ? '' : $this->directory) as $segment) {
            match ($segment) {
                '', '.' => null,
                '..' => array_pop($segments),
                default => $segments[] = $segment,
            };
        }

        return implode('/', [rtrim($workspace, '/'), ...$segments]);
    }

    /**
     * The LimitedRun the host runs for the condition in the workspace.
     */
    public function runIn(string $workspace): LimitedRun
    {
        return new LimitedRun(
            [$this->executable, ...$this->arguments],
            $this->folderIn($workspace),
            $this->timeoutSeconds * 1000,
            $this->outputBytes,
        );
    }

    /**
     * The run in the agent's own checkout; the clean-worktree check is also told the checkout and the branch the work
     * must sit on, so it judges the agent's worktree, never the shared root.
     */
    public function runInCheckout(string $checkout, string|null $branch): LimitedRun
    {
        $run = $this->runIn($checkout);

        if ($this->key !== self::CLEAN_WORKTREE || $branch === null) {
            return $run;
        }

        return new LimitedRun([...$run->argv, $checkout, $branch], $run->folder, $run->deadlineMs, $run->outputLimit);
    }

    /**
     * The built-in check every writing subagent must pass: no tracked or untracked change is left uncommitted.
     */
    public static function cleanWorktree(): self
    {
        return new self(
            self::CLEAN_WORKTREE,
            'Clean worktree',
            '/opt/journal/bin/journal-check',
            ['worktree-clean'],
            [AccessType::Read, AccessType::Execute],
            'workspace',
            self::DEFAULT_SECONDS,
            self::OUTPUT_BYTES,
            'Uncommitted work remains. Commit intended changes, then request stop again.',
        );
    }
}
