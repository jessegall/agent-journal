<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos;

use App\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Dto;

/**
 * One container as Docker lists it: its id, its first name, the image it runs, its state and Docker's own line about
 * it, such as Up 5 minutes.
 *
 * @deprecated
 */
final class ContainerSummary extends Dto
{
    /**
     * @param  list<string>  $names
     * @param  array<string, string>  $labels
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
    ) {}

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
