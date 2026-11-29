<?php

declare(strict_types=1);

namespace App\Values;

use App\Projects\Enums\ProjectSelectionType;
use App\Projects\Exceptions\ProjectNotChosen;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The projects a request reads: all of them, one, or none, where none still sees Global records.
 */
final readonly class ProjectSelection
{
    /**
     * The query parameter an address names its record's project by, so opening it shows that project.
     */
    public const string ADDRESS_PARAMETER = 'project';

    /**
     * @param  Option<string>  $project
     */
    private function __construct(
        public ProjectSelectionType $type,
        private Option $project,
    ) {}

    public static function all(): self
    {
        return new self(ProjectSelectionType::All, None::create());
    }

    public static function none(): self
    {
        return new self(ProjectSelectionType::None, None::create());
    }

    public static function of(string $projectId): self
    {
        return new self(ProjectSelectionType::Project, new Some($projectId));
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
     * @throws ProjectNotChosen
     */
    public function projectId(): string
    {
        return $this->project->getOrThrow(ProjectNotChosen::forSelection());
    }

    /**
     * The selection as one word that a search handle or a continuation is bound to: the project id, all or none.
     */
    public function key(): string
    {
        return $this->project->getOrElse($this->type->value);
    }
}
