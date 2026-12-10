<?php

declare(strict_types=1);

namespace Domain\Actors\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * An actor as it is sent out: its id.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ActorResource extends Resource
{
    public function __construct(public readonly string $id) {}
}
