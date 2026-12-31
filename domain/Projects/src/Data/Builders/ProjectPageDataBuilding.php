<?php

declare(strict_types=1);

namespace Domain\Projects\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Http\Data\ReaderStateData;
use Domain\Projects\Data\ProjectFilesData;
use Domain\Projects\Data\ProjectPageData;
use Domain\Projects\Data\ProjectSectionData;
use Spatie\LaravelData\Optional;

/**
 * Builds a ProjectPageData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class ProjectPageDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'state',
        'waysTitle',
        'files',
        'agents',
        'chats',
        'docker',
        'tests',
        'backups',
        'momentsTitle',
        'factsTitle',
        'removal',
    ];

    /**
     * The builder with the state set.
     *
     * @param  ReaderStateData  $state
     * @return self
     */
    public function state(ReaderStateData $state): self
    {
        return $this->with('state', $state);
    }

    /**
     * The builder with the facts set.
     *
     * @param  list<string>  $facts
     * @return self
     */
    public function facts(array $facts): self
    {
        return $this->with('facts', $facts);
    }

    /**
     * The builder with the notices set.
     *
     * @param  array<mixed>  $notices
     * @return self
     */
    public function notices(array $notices): self
    {
        return $this->with('notices', $notices);
    }

    /**
     * The builder with the ways title set.
     *
     * @param  string  $waysTitle
     * @return self
     */
    public function waysTitle(string $waysTitle): self
    {
        return $this->with('waysTitle', $waysTitle);
    }

    /**
     * The builder with the ways set.
     *
     * @param  array<mixed>  $ways
     * @return self
     */
    public function ways(array $ways): self
    {
        return $this->with('ways', $ways);
    }

    /**
     * The builder with the files set.
     *
     * @param  (ProjectFilesData | Optional)  $files
     * @return self
     */
    public function files(ProjectFilesData|Optional $files): self
    {
        return $this->with('files', $files);
    }

    /**
     * The builder with the agents set.
     *
     * @param  (ProjectSectionData | Optional)  $agents
     * @return self
     */
    public function agents(ProjectSectionData|Optional $agents): self
    {
        return $this->with('agents', $agents);
    }

    /**
     * The builder with the chats set.
     *
     * @param  (ProjectSectionData | Optional)  $chats
     * @return self
     */
    public function chats(ProjectSectionData|Optional $chats): self
    {
        return $this->with('chats', $chats);
    }

    /**
     * The builder with the docker set.
     *
     * @param  (ProjectSectionData | Optional)  $docker
     * @return self
     */
    public function docker(ProjectSectionData|Optional $docker): self
    {
        return $this->with('docker', $docker);
    }

    /**
     * The builder with the tests set.
     *
     * @param  (ProjectSectionData | Optional)  $tests
     * @return self
     */
    public function tests(ProjectSectionData|Optional $tests): self
    {
        return $this->with('tests', $tests);
    }

    /**
     * The builder with the backups set.
     *
     * @param  (ProjectSectionData | Optional)  $backups
     * @return self
     */
    public function backups(ProjectSectionData|Optional $backups): self
    {
        return $this->with('backups', $backups);
    }

    /**
     * The builder with the moments title set.
     *
     * @param  string  $momentsTitle
     * @return self
     */
    public function momentsTitle(string $momentsTitle): self
    {
        return $this->with('momentsTitle', $momentsTitle);
    }

    /**
     * The builder with the moments set.
     *
     * @param  array<mixed>  $moments
     * @return self
     */
    public function moments(array $moments): self
    {
        return $this->with('moments', $moments);
    }

    /**
     * The builder with the facts title set.
     *
     * @param  string  $factsTitle
     * @return self
     */
    public function factsTitle(string $factsTitle): self
    {
        return $this->with('factsTitle', $factsTitle);
    }

    /**
     * The builder with the fields set.
     *
     * @param  array<mixed>  $fields
     * @return self
     */
    public function fields(array $fields): self
    {
        return $this->with('fields', $fields);
    }

    /**
     * The builder with the removal set.
     *
     * @param  (ProjectSectionData | Optional)  $removal
     * @return self
     */
    public function removal(ProjectSectionData|Optional $removal): self
    {
        return $this->with('removal', $removal);
    }

    /**
     * The builder with the has watched computer set.
     *
     * @param  bool  $hasWatchedComputer
     * @return self
     */
    public function hasWatchedComputer(bool $hasWatchedComputer): self
    {
        return $this->with('hasWatchedComputer', $hasWatchedComputer);
    }

    /**
     * The builder with the tabs set.
     *
     * @param  array<mixed>  $tabs
     * @return self
     */
    public function tabs(array $tabs): self
    {
        return $this->with('tabs', $tabs);
    }

    /**
     * The builder with the choices set.
     *
     * @param  array<mixed>  $choices
     * @return self
     */
    public function choices(array $choices): self
    {
        return $this->with('choices', $choices);
    }

    /**
     * The ProjectPageData of the values set; refused while a required value is missing.
     *
     * @return ProjectPageData
     *
     * @throws BuildIncomplete
     */
    public function build(): ProjectPageData
    {
        return $this->built(ProjectPageData::class, self::REQUIRED);
    }
}
