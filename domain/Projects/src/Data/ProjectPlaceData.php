<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderFieldData;
use App\Http\Data\ReaderStateData;
use App\Http\Data\UsageData;
use Closure;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One place a project's files are in, such as a user's own machine, this server or its repository: its name and state, where
 * the files are in it, what that means, and what goes between it and the place under it. An empty place holds no files
 * yet.
 */
#[TypeScript]
final class ProjectPlaceData extends JournalData
{
    /**
     * The key of the place of this server, which the domain that brought its files in adds to.
     */
    public const string SERVER = 'server';

    /**
     * The key of the place of the repository, which the domain that brought its files in adds to.
     */
    public const string REPOSITORY = 'repository';

    /**
     * @param  string  $key
     * @param  Icon  $icon
     * @param  string  $name
     * @param  bool  $isEmpty
     * @param  ReaderStateData|Optional  $state
     * @param  string|Optional  $location
     * @param  string|Optional  $note
     * @param  ReaderFieldData|Optional  $command
     * @param  ProjectCommitData|Optional  $commit
     * @param  UsageData|Optional  $space
     * @param  ProjectMovesData|Optional  $moves
     * @param  list<PageActionData>  $actions
     */
    public function __construct(
        public readonly string $key,
        public readonly Icon $icon,
        public readonly string $name,
        public readonly bool $isEmpty,
        public readonly ReaderStateData|Optional $state = new Optional(),
        public readonly string|Optional $location = new Optional(),
        public readonly string|Optional $note = new Optional(),
        public readonly ReaderFieldData|Optional $command = new Optional(),
        public readonly ProjectCommitData|Optional $commit = new Optional(),
        public readonly UsageData|Optional $space = new Optional(),
        public readonly ProjectMovesData|Optional $moves = new Optional(),
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions = [],
    ) {}

    /**
     * The place with only the actions that are offered, also between it and the place under it.
     *
     * @param  Closure(PageActionData): bool  $isOffered
     * @return self
     */
    public function offering(Closure $isOffered): self
    {
        return clone ($this, [
            'actions' => array_values(array_filter($this->actions, $isOffered)),
            'moves' => $this->offeredMoves($isOffered),
        ]);
    }

    /**
     * What goes between the place and the one under it with only the actions that are offered, when it has that.
     *
     * @param  Closure(PageActionData): bool  $isOffered
     * @return ProjectMovesData|Optional
     */
    private function offeredMoves(Closure $isOffered): ProjectMovesData|Optional
    {
        if ($this->moves instanceof Optional) {
            return $this->moves;
        }

        return $this->moves->offering($isOffered);
    }

    /**
     * The place with what goes between it and the place under it.
     */
    public function withMoves(ProjectMovesData $moves): self
    {
        return clone ($this, ['moves' => $moves]);
    }

    /**
     * The place with the branch and the commit its files were taken from.
     */
    public function withCommit(ProjectCommitData $commit): self
    {
        return clone ($this, ['commit' => $commit]);
    }
}
