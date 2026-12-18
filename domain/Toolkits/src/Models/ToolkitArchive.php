<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\ArchiveFileData;
use Domain\Toolkits\Data\ArchiveFindingsData;
use Domain\Toolkits\Data\InstallStepData;
use Domain\Toolkits\Data\VerifyToolkitArchiveData;
use Domain\Toolkits\Enums\ArchiveStatus;
use Domain\Toolkits\Events\ToolkitArchiveChanged;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Resources\ToolkitArchiveResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A release archive a user wants programs from: checked once by a job, and saved as tools once.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $name
 * @property string $url
 * @property string $sha256
 * @property string $platform
 * @property array<array-key, mixed> $programs
 * @property ArchiveStatus $status
 * @property Option<string> $problem
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
final class ToolkitArchive extends RootModel
{
    use BelongsToOneActor;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ArchiveStatus::Checking,
    ];

    /**
     * @column status \Domain\Toolkits\Enums\ArchiveStatus
     * @column problem \App\Engine\Options\Option<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'programs' => 'array',
            'status' => ArchiveStatus::class,
            'problem' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The archive, waiting for its check; refused when a tool here gives one of its commands already.
     *
     * @param  Actor  $actor
     * @param  VerifyToolkitArchiveData  $data
     * @return self
     *
     * @throws ToolkitRefused
     */
    public static function create(Actor $actor, VerifyToolkitArchiveData $data): self
    {
        self::assertCommandsFree($data);

        $archive = new self();

        $archive->setActor($actor);
        $archive->fillFromData($data);
        $archive->save();

        $archive->raise(new ToolkitArchiveChanged($archive->id, $archive->status));

        return $archive;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps what the check found; one that came in before stays.
     */
    public function recordFindings(ArchiveFindingsData $findings): void
    {
        if ($this->status->isNot(ArchiveStatus::Checking)) {
            return;
        }

        if ($findings->problem !== '') {
            $this->problem = $findings->problem;

            $this->changeStatus(ArchiveStatus::Refused);

            return;
        }

        $this->programs = array_map(self::rawProgram(...), $findings->programs);

        $this->changeStatus(ArchiveStatus::Checked);
    }

    /**
     * Records that the programs are tools now.
     *
     * @throws ArchiveRefused
     */
    public function finish(): void
    {
        $this->assertReady();

        $this->changeStatus(ArchiveStatus::Saved);
    }

    // ----------[ Getters ]----------

    /**
     * The install step that unpacks the archive's programs into a folder of the key, for the drafter to save.
     */
    public function installStep(string $key): InstallStepData
    {
        return InstallStepData::ofArchive($key, $this->url, $this->sha256, $this->platform, $this->programList());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ToolkitArchiveResource
    {
        return ToolkitArchiveResource::from($this);
    }

    /**
     * The programs of the archive, with the digest of each once it was checked.
     *
     * @return list<ArchiveFileData>
     */
    public function programList(): array
    {
        return array_values(ArchiveFileData::collect($this->programs));
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses two programs under one command, or a command a tool here gives already.
     *
     * @param  VerifyToolkitArchiveData  $data
     * @return void
     *
     * @throws ToolkitRefused
     */
    private static function assertCommandsFree(VerifyToolkitArchiveData $data): void
    {
        $data->assertCommandsDiffer();

        $commands = array_map(self::commandOf(...), $data->programs);

        foreach (ToolkitEntry::query()->available()->offeringAnyProgram($commands)->get() as $tool) {
            $taken = array_values(array_intersect($commands, $tool->definition->typed()->availablePrograms()));

            throw ToolkitRefused::programTaken($taken[0], $tool->key);
        }
    }

    /**
     * Refuses to save an archive that was not checked or was saved already.
     *
     * @throws ArchiveRefused
     */
    private function assertReady(): void
    {
        if ($this->status->isNot(ArchiveStatus::Checked)) {
            throw ArchiveRefused::notChecked();
        }
    }

    // ----------[ Internals ]----------

    /**
     * The command a program of the archive is called by.
     */
    private static function commandOf(ArchiveFileData $program): string
    {
        return $program->command;
    }

    /**
     * One program as the row the JSON column keeps.
     *
     * @param  ArchiveFileData  $program
     * @return array<string, mixed>
     */
    private static function rawProgram(ArchiveFileData $program): array
    {
        return $program->toArray();
    }

    /**
     * Moves the check on to the status.
     */
    private function changeStatus(ArchiveStatus $status): void
    {
        $this->status = $status;

        $this->save();

        $this->raise(new ToolkitArchiveChanged($this->id, $this->status));
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the archives to those the actor had checked.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forActor(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }
}
