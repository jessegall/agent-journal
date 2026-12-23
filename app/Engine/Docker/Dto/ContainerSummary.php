<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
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
     * Whether the container is of no use once it ended: it was started for one piece of work, or runs an agent's
     * driver.
     */
    public function isOfOneRun(): bool
    {
        return isset($this->labels[ContainerStart::TEMPORARY_LABEL]) || $this->actorId()->isDefined();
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
