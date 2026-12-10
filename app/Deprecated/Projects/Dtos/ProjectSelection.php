<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Dtos;

use App\Deprecated\Projects\Enums\ProjectSelectionType;
use App\Deprecated\Projects\Exceptions\ProjectNotSelected;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Dto;
use App\Deprecated\Projects\Dtos\ProjectOwner;

/**
 * The projects a request reads: all of them, one, or none, where none still sees Global records.
 *
 * @deprecated
 */
final class ProjectSelection extends Dto
{
    /**
     * @param  Option<string>  $project
     * @param  Option<string>  $unassignedAgent
     */
    private function __construct(
        public readonly ProjectSelectionType $type,
        private readonly Option $project,
        private readonly Option $unassignedAgent,
    ) {}

    public static function all(): self
    {
        return new self(ProjectSelectionType::All, None::create(), None::create());
    }

    public static function none(): self
    {
        return new self(ProjectSelectionType::None, None::create(), None::create());
    }

    /**
     * The selection its key names: every project, none, or the one project the key is the id of.
     */
    public static function fromKey(string $key): self
    {
        return match (ProjectSelectionType::tryFrom($key)) {
            ProjectSelectionType::All => self::all(),
            ProjectSelectionType::None => self::none(),
            default => self::of($key),
        };
    }

    public static function forUnassignedAgent(string $agentId): self
    {
        return new self(ProjectSelectionType::None, None::create(), new Some($agentId));
    }

    public function isForUnassignedAgent(): bool
    {
        return $this->unassignedAgent->isDefined();
    }

    public function isForUnassignedAgentId(string $agentId): bool
    {
        return $this->unassignedAgent->filter(fn (string $id) => $id === $agentId)->isDefined();
    }

    public static function of(string $projectId): self
    {
        return new self(ProjectSelectionType::Project, new Some($projectId), None::create());
    }

    /**
     * What a record of the owner may reach: its own project and Global, or only Global for a Global owner.
     */
    public static function reachableFrom(ProjectOwner $owner): self
    {
        if ($owner->isGlobal()) {
            return self::none();
        }

        return self::of($owner->projectId());
    }

    /**
     * Whether a record of the project shows under this selection: every project's under All, its own under one.
     */
    public function includes(string $projectId): bool
    {
        return match ($this->type) {
            ProjectSelectionType::All => true,
            ProjectSelectionType::Project => $this->project->get() === $projectId,
            ProjectSelectionType::None => false,
        };
    }

    /**
     * @throws ProjectNotSelected
     */
    public function projectId(): string
    {
        return $this->project->getOrThrow(ProjectNotSelected::forSelection());
    }

    /**
     * The one project the selection names; none when it names every project or none.
     *
     * @return Option<ProjectOwner>
     */
    public function owner(): Option
    {
        return $this->project->map(ProjectOwner::forProject(...));
    }

    /**
     * The selection as one word that a search handle or a continuation is bound to: the project id, all or none.
     */
    public function key(): string
    {
        return $this->project->getOrElse($this->type->value);
    }
}
