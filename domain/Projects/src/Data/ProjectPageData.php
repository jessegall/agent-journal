<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Http\Actions\Contracts\ActionOffer;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderFieldData;
use App\Http\Data\ReaderStateData;
use App\Http\Data\WayData;
use Closure;
use Domain\Projects\Data\Builders\ProjectPageDataBuilder;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the page of a project shows: its state in one line, what is wrong or under way, its sections, and what
 * happened in it lately. A project without files has the ways to give it some instead of the sections about them.
 */
#[Buildable]
#[TypeScript]
final class ProjectPageData extends JournalData implements ActionOffer
{
    use ProjectPageDataBuilder;

    /**
     * The most moments shown.
     */
    public const int MOMENT_MAXIMUM = 5;

    /**
     * @param  ReaderStateData  $state
     * @param  list<string>  $facts
     * @param  list<ProjectNoticeData>  $notices
     * @param  string  $waysTitle
     * @param  list<WayData>  $ways
     * @param  ProjectFilesData|Optional  $files
     * @param  ProjectSectionData|Optional  $agents
     * @param  ProjectSectionData|Optional  $chats
     * @param  ProjectSectionData|Optional  $docker
     * @param  ProjectSectionData|Optional  $tests  where its tests run
     * @param  ProjectSectionData|Optional  $backups
     * @param  string  $momentsTitle
     * @param  list<ProjectMomentData>  $moments
     * @param  string  $factsTitle
     * @param  list<ReaderFieldData>  $fields
     * @param  ProjectSectionData|Optional  $removal
     * @param  bool  $hasWatchedComputer
     * @param  list<ProjectTabData>  $tabs
     * @param  list<ProjectSelectData>  $choices
     */
    public function __construct(
        public readonly ReaderStateData $state,
        public readonly array $facts,
        #[DataCollectionOf(ProjectNoticeData::class)]
        public readonly array $notices,
        public readonly string $waysTitle,
        #[DataCollectionOf(WayData::class)]
        public readonly array $ways,
        public readonly ProjectFilesData|Optional $files,
        public readonly ProjectSectionData|Optional $agents,
        public readonly ProjectSectionData|Optional $chats,
        public readonly ProjectSectionData|Optional $docker,
        public readonly ProjectSectionData|Optional $tests,
        public readonly ProjectSectionData|Optional $backups,
        public readonly string $momentsTitle,
        #[DataCollectionOf(ProjectMomentData::class)]
        public readonly array $moments,
        public readonly string $factsTitle,
        #[DataCollectionOf(ReaderFieldData::class)]
        public readonly array $fields,
        public readonly ProjectSectionData|Optional $removal,
        public readonly bool $hasWatchedComputer,
        #[DataCollectionOf(ProjectTabData::class)]
        public readonly array $tabs,
        #[DataCollectionOf(ProjectSelectData::class)]
        public readonly array $choices = [],
    ) {}

    /**
     * {@inheritDoc}
     *
     * Without any way to remove it, that section is left out.
     */
    #[Override]
    public function offering(Closure $isOffered): static
    {
        $notices = array_map(
            static fn (ProjectNoticeData $notice): ProjectNoticeData => $notice->offering($isOffered),
            $this->notices,
        );

        $ways = array_filter($this->ways, static fn (WayData $way): bool => $isOffered($way->action));

        return clone ($this, [
            'notices' => $notices,
            'ways' => array_values($ways),
            'files' => $this->offeredFiles($isOffered),
            'agents' => self::offeredSection($this->agents, $isOffered),
            'chats' => self::offeredSection($this->chats, $isOffered),
            'docker' => self::offeredSection($this->docker, $isOffered),
            'tests' => self::offeredSection($this->tests, $isOffered),
            'backups' => self::offeredSection($this->backups, $isOffered),
            'removal' => $this->offeredRemoval($isOffered),
        ]);
    }

    /**
     * The files with only the actions that are offered, when the page has them.
     *
     * @param  Closure(PageActionData): bool  $isOffered
     * @return ProjectFilesData|Optional
     */
    private function offeredFiles(Closure $isOffered): ProjectFilesData|Optional
    {
        if ($this->files instanceof Optional) {
            return $this->files;
        }

        return $this->files->offering($isOffered);
    }

    /**
     * The ways to remove the project that are offered; left out without any.
     *
     * @param  Closure(PageActionData): bool  $isOffered
     * @return ProjectSectionData|Optional
     */
    private function offeredRemoval(Closure $isOffered): ProjectSectionData|Optional
    {
        $removal = self::offeredSection($this->removal, $isOffered);

        if ($removal instanceof Optional) {
            return $removal;
        }

        return $removal->withUsableItems();
    }

    /**
     * The section with only the actions that are offered, when the page has it.
     *
     * @param  ProjectSectionData|Optional  $section
     * @param  Closure(PageActionData): bool  $isOffered
     * @return ProjectSectionData|Optional
     */
    private static function offeredSection(
        ProjectSectionData|Optional $section,
        Closure $isOffered,
    ): ProjectSectionData|Optional {
        if ($section instanceof Optional) {
            return $section;
        }

        return $section->offering($isOffered);
    }

    /**
     * The page of a project whose files are not there yet: the state and the notice say why, and no other way to give it
     * files is offered.
     */
    public function withoutFiles(ReaderStateData $state, ProjectNoticeData $notice): self
    {
        return clone ($this, [
            'state' => $state,
            'notices' => [$notice, ...$this->notices],
            'ways' => [],
        ]);
    }

    /**
     * The page with one more tab, which opens a page about the project.
     */
    public function withTab(string $label, string $href): self
    {
        $tab = ProjectTabData::from([
            'label' => $label,
            'href' => $href,
        ]);

        return clone ($this, ['tabs' => [...$this->tabs, $tab]]);
    }

    /**
     * The page with one more setting to choose a value for.
     */
    public function withChoice(ProjectSelectData $choice): self
    {
        return clone ($this, ['choices' => [...$this->choices, $choice]]);
    }

    /**
     * The page with one more fact about the project.
     */
    public function withField(ReaderFieldData $field): self
    {
        return clone ($this, ['fields' => [...$this->fields, $field]]);
    }

    /**
     * The page with the notice before the others.
     */
    public function withNotice(ProjectNoticeData $notice): self
    {
        return clone ($this, ['notices' => [$notice, ...$this->notices]]);
    }

    /**
     * The page with one more way to give the project files, while it offers any.
     */
    public function withWay(WayData $way): self
    {
        if ($this->ways === []) {
            return $this;
        }

        return clone ($this, ['ways' => [...$this->ways, $way]]);
    }

    /**
     * The page with the places the files are in changed by the closure, when it shows them.
     *
     * @param  Closure(list<ProjectPlaceData>): list<ProjectPlaceData>  $change
     * @return self
     */
    public function changingPlaces(Closure $change): self
    {
        if ($this->files instanceof Optional) {
            return $this;
        }

        return clone ($this, ['files' => $this->files->withPlaces($change($this->files->places))]);
    }

    /**
     * The page with the chats of the agents that work in the project.
     */
    public function withChats(ProjectSectionData $chats): self
    {
        return clone ($this, ['chats' => $chats]);
    }

    /**
     * The page with the moments among those it has, the newest first and only as many as it shows.
     */
    public function withMoments(ProjectMomentData ...$moments): self
    {
        $all = [...$this->moments, ...array_values($moments)];

        usort(
            $all,
            static fn (ProjectMomentData $first, ProjectMomentData $second): int => $second->time <=> $first->time,
        );

        return clone ($this, ['moments' => array_slice($all, 0, self::MOMENT_MAXIMUM)]);
    }
}
