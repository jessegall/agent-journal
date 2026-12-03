<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\SubagentJob;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Resource;
use App\Agents\Dtos\SubagentPosition;

/**
 * What a branch cursor carries, sealed by the journal: the viewer, root and parent it was made for, and the job the
 * next page starts after.
 */
final class SubagentCursorData extends Resource
{
    public function __construct(
        public readonly string $viewerType,
        public readonly string $viewerId,
        public readonly string $rootId,
        public readonly string $parentId,
        public readonly CarbonImmutable $createdAt,
        public readonly string $jobId,
    ) {}

    public static function after(SubagentJob $job, ActorReference $viewer, Agent $root, string $parentId): self
    {
        return self::from([
            'viewerType' => $viewer->type,
            'viewerId' => $viewer->id,
            'rootId' => $root->id,
            'parentId' => $parentId,
            'createdAt' => $job->created_at,
            'jobId' => $job->id,
        ]);
    }

    public function isFor(ActorReference $viewer, Agent $root, string $parentId): bool
    {
        return $this->viewerType === $viewer->type
            && $this->viewerId === $viewer->id
            && $this->rootId === $root->id
            && $this->parentId === $parentId;
    }

    public function position(): SubagentPosition
    {
        return new SubagentPosition($this->createdAt, $this->jobId);
    }
}
