<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Dtos;

use App\Deprecated\Skills\Enums\GenerationStatus;
use JsonSerializable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * Where the newest generation of the catalogue stands: ready, failed with its reason, or retired.
 *
 * @deprecated
 */
final class GenerationReport extends Dto implements JsonSerializable
{
    public function __construct(
        #[Ulid]
        public readonly string $generationId,
        public readonly GenerationStatus $status,
        public readonly string $catalogueDigest,
        public readonly string|null $error = null,
    ) {}

    /**
     * @return array{generation: string, state: string, digest: string, error: string|null}
     */
    public function jsonSerialize(): array
    {
        return [
            'generation' => $this->generationId,
            'state' => $this->status->value,
            'digest' => $this->catalogueDigest,
            'error' => $this->error,
        ];
    }
}
