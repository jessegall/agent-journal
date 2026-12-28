<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Enums\ContainerPurpose;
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
     * How Docker writes an image that has no name.
     */
    private const string NAMELESS_IMAGE = 'sha256:';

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
    ) {}

    /**
     * Whether the container is of no use once it ended: it was started for one piece of work, runs an agent's driver, or
     * is a step of an image build.
     */
    public function isOfOneRun(): bool
    {
        return isset($this->labels[ContainerStart::TEMPORARY_LABEL])
            || $this->actorId()->isDefined()
            || $this->isBuildStep();
    }

    /**
     * Whether Docker made the container for a step of an image build: it runs an image without a name, and has a name
     * the journal gives none of its own.
     */
    private function isBuildStep(): bool
    {
        return str_starts_with($this->image, self::NAMELESS_IMAGE)
            && ! str_starts_with($this->name(), self::JOURNAL_NAME);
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
