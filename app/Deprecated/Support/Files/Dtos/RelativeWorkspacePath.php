<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files\Dtos;

use App\Deprecated\Support\Files\Exceptions\WorkspacePathRefused;
use Spatie\LaravelData\Dto;

/**
 * A folder inside a workspace source, relative to its root, made only from a verified registration or from ids the
 * journal generated, never from a request: no absolute path, no step up and no empty or current part.
 *
 * @deprecated
 */
final class RelativeWorkspacePath extends Dto
{
    /**
     * The folder under a project's root that holds every agent's worktree, one per environment and agent.
     */
    public const string WORKTREES_FOLDER = '.journal/worktrees';

    private function __construct(public readonly string $path) {}

    /**
     * A folder a verified registration names.
     *
     * @throws WorkspacePathRefused
     */
    public static function ofRegistration(string $path): self
    {
        $pieces = explode('/', $path);

        if (self::hasInvalidRelativePath($path, $pieces)) {
            throw WorkspacePathRefused::leaving($path);
        }

        return new self($path);
    }

    /**
     * The worktree of one agent in one project, under the project's own .journal folder.
     *
     * @throws WorkspacePathRefused when an id is not one plain part
     */
    public static function agentWorktree(string $projectId, string $agentId): self
    {
        self::assertId($projectId);
        self::assertId($agentId);

        return self::ofRegistration(self::WORKTREES_FOLDER."/{$projectId}/{$agentId}");
    }

    public static function agentScratch(string $agentId): self
    {
        self::assertId($agentId);

        return self::ofRegistration(".journal/agents/{$agentId}/files");
    }

    private static function assertId(string $id): void
    {
        if (self::isPathIdentifier($id)) {
            throw WorkspacePathRefused::leaving($id);
        }
    }

    private static function isPathIdentifier(string $id): bool
    {
        return preg_match('/^[A-Za-z0-9]+$/', $id) !== 1;
    }

    /**
     * @param  array<array-key, mixed>  $pieces
     *
     * @phpstan-assert-if-false !='' $path
     */
    private static function hasInvalidRelativePath(string $path, array $pieces): bool
    {
        return $path === '' || str_starts_with($path, '/') || array_intersect($pieces, ['', '.', '..']) !== [];
    }
}
