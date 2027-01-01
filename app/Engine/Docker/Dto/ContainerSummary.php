<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalDto;
use App\Engine\Docker\Enums\ContainerPurpose;
use App\Engine\Docker\Enums\VolumeLabel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ExternalId;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * One container as Docker lists it: its id, its first name, the image it runs, its state and Docker's own line about
 * it, such as Up 5 minutes.
 */
final class ContainerSummary extends JournalDto
{
    /**
     * How the name of each container the journal starts begins.
     */
    private const string JOURNAL_NAME = 'journal-';

    /**
     * The state of a container that runs.
     */
    private const string RUNNING = 'running';

    /**
     * The state of a container whose command is over.
     */
    private const string ENDED = 'exited';

    /**
     * The state of a container that was made and never started.
     */
    private const string CREATED = 'created';

    /**
     * @param  string  $id
     * @param  list<string>  $names
     * @param  string  $image
     * @param  string  $state
     * @param  string  $status
     * @param  int  $created
     * @param  array<string, string>  $labels
     * @param  Option<string>  $imageId  the id of the image the container runs, also when it has stopped
     * @param  list<array<string, mixed>>  $mounts  each mount as Docker lists it
     */
    public function __construct(
        #[MapInputName('Id')]
        #[ExternalId('Docker')]
        public readonly string $id,
        #[MapInputName('Names')]
        public readonly array $names,
        #[MapInputName('Image')]
        public readonly string $image,
        #[MapInputName('State')]
        public readonly string $state,
        #[MapInputName('Status')]
        public readonly string $status,
        #[MapInputName('Created')]
        public readonly int $created,
        #[MapInputName('Labels')]
        public readonly array $labels,
        #[ExternalId('Docker')]
        #[MapInputName('ImageID')]
        public readonly Option $imageId = new None(),
        #[MapInputName('Mounts')]
        #[RawData('as the Docker API answers it')]
        public readonly array $mounts = [],
    ) {}

    /**
     * Whether the container mounts the folder of the daemon's machine, also where Docker puts a prefix before its path.
     */
    public function mountsFolder(string $folder): bool
    {
        return array_any($this->mounts, static fn (array $mount): bool => Option::fromArraysValue($mount, 'Source')
            ->filter(static fn (string $source): bool => str_ends_with($source, $folder))
            ->isDefined());
    }

    /**
     * The paths the container has a mount at.
     *
     * @return list<string>
     */
    public function mountTargets(): array
    {
        return array_column($this->mounts, 'Destination');
    }

    /**
     * Whether the container is of no use once it ended: it was started for one piece of work or runs an agent's driver.
     */
    public function isOfOneRun(): bool
    {
        return isset($this->labels[ContainerStart::TEMPORARY_LABEL])
            || $this->actorId()->isDefined();
    }

    /**
     * Whether the installation made the container: by its label, or by the journal's name for one made before containers
     * carried the label.
     */
    public function isOfInstallation(string $installationId): bool
    {
        return Option::fromArraysValue($this->labels, VolumeLabel::Installation->value)
            ->map(static fn (string $label): bool => $label === $installationId)
            ->getOrCall($this->hasJournalName(...));
    }

    /**
     * Whether the name of the container is one the journal gives.
     */
    private function hasJournalName(): bool
    {
        return str_starts_with($this->name(), self::JOURNAL_NAME);
    }

    /**
     * The actor whose driver the container runs; none for a container of no actor.
     *
     * @return Option<string>
     */
    public function actorId(): Option
    {
        return Option::fromValue($this->labels[ContainerStart::ACTOR_LABEL] ?? null);
    }

    /**
     * What the container is for; none for one that is not of the journal, or that was made without the label.
     *
     * @return Option<ContainerPurpose>
     */
    public function purpose(): Option
    {
        return Option::fromArraysValue($this->labels, ContainerStart::PURPOSE_LABEL)
            ->flatMap(static fn (string $label): Option => Option::fromValue(ContainerPurpose::tryFrom($label)));
    }

    /**
     * Whether the container runs now.
     */
    public function isRunning(): bool
    {
        return $this->state === self::RUNNING;
    }

    /**
     * Whether the command of the container is over.
     */
    public function isEnded(): bool
    {
        return $this->state === self::ENDED;
    }

    /**
     * Whether the work the container was made for is over since before the time: it ended, or it was made and never
     * started. A check of an image takes seconds, so one made before the time is over also while it still runs.
     *
     * @param  CarbonImmutable  $time
     * @param  Option<int>  $endedAt  when it was first seen ended; none for one that is not
     * @return bool
     */
    public function isLeftBehind(CarbonImmutable $time, Option $endedAt = new None()): bool
    {
        if ($this->isProbe() || $this->state === self::CREATED) {
            return $this->isMadeBefore($time);
        }

        return $endedAt->filter(static fn (int $at): bool => $at <= $time->getTimestamp())->isDefined();
    }

    /**
     * Whether the container only checks an image.
     */
    public function isProbe(): bool
    {
        return isset($this->labels[ContainerStart::PROBE_LABEL]);
    }

    /**
     * Whether Docker made the container before the time.
     */
    public function isMadeBefore(CarbonImmutable $time): bool
    {
        return $this->created < $time->getTimestamp();
    }

    /**
     * When Docker made the container, as an ISO 8601 time.
     */
    public function createdAt(): string
    {
        return gmdate('Y-m-d\\TH:i:s\\Z', $this->created);
    }

    /**
     * The container's name without Docker's leading slash.
     */
    public function name(): string
    {
        return ltrim($this->names[0] ?? $this->id, '/');
    }
}
