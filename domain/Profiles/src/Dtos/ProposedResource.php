<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use App\Access\Data\ResourceRequest;
use App\Access\Enums\ResourceType;
use Spatie\LaravelData\Dto;

/**
 * One resource an operation of a proposed profile asks for, as the proposal writes it.
 *
 * @deprecated
 */
final class ProposedResource extends Dto
{
    public function __construct(
        public readonly ResourceType $type,
        public readonly string $target,
    ) {}

    public function toResourceRequest(): ResourceRequest
    {
        return new ResourceRequest($this->type, $this->target);
    }
}
