<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * What a new project is made with.
 */
final class CreateProjectData extends CommandData
{
    /**
     * The most characters the name of a project holds.
     */
    public const int NAME_LIMIT = 120;

    /**
     * @param  string  $name
     * @param  bool  $startsRepository
     * @param  string|Optional  $remote  the address of the Git repository the project is cloned from; left out for any other
     * @param  Option<string>  $folder  the folder on the host the project lives in; left out for a project without one
     * @param  Option<string>  $branch  the branch of the remote it is cloned on; left out for the default branch
     */
    public function __construct(
        #[Trimmed]
        #[Max(self::NAME_LIMIT)]
        public readonly string $name,
        #[ChildValue]
        public readonly bool $startsRepository = false,
        #[Max(1000)]
        public readonly string|Optional $remote = new Optional(),
        #[Max(400)]
        #[ChildValue]
        public readonly Option $folder = new None(),
        #[Max(250)]
        public readonly Option $branch = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $name
     * @param  bool  $startsRepository
     * @param  string|Optional  $remote
     * @param  string|Option<string>|null  $folder
     * @param  string|Option<string>|null  $branch
     * @return static
     */
    public static function new(
        string $name,
        bool $startsRepository = false,
        string|Optional $remote = new Optional(),
        string|Option|null $folder = null,
        string|Option|null $branch = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * A new project of the name, whose files the journal keeps in a Git repository of its own.
     */
    public static function newRepository(string $name): self
    {
        return self::new($name, true);
    }

    /**
     * A project cloned from the Git repository at the address on the branch, named after it, with no folder yet.
     */
    public static function clonedFrom(string $remote, string $branch): self
    {
        return self::new(basename($remote, '.git'), remote: $remote, branch: $branch);
    }

    /**
     * Whether the project gets a volume of its own at once: a new repository, or a clone of a remote without a folder.
     */
    public function makesVolume(): bool
    {
        return $this->startsRepository || $this->isClone();
    }

    /**
     * The remote the project starts as a clone of; none for any other project.
     *
     * @return Option<string>
     */
    public function clonedRemote(): Option
    {
        if ($this->isClone() && is_string($this->remote)) {
            return new Some($this->remote);
        }

        return new None();
    }

    /**
     * The same project, cloned from the address.
     */
    public function clonedAt(string $address): self
    {
        return self::new($this->name, $this->startsRepository, $address, $this->folder, $this->branch);
    }

    /**
     * Whether the project starts as a clone of a remote repository, in no folder of its own.
     */
    private function isClone(): bool
    {
        return is_string($this->remote) && $this->folder->isEmpty();
    }
}
