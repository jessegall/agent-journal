<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use Domain\Profiles\Support\PolicyOverride;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The top of a proposed profile configuration as it is written: its revision, the project's override of every profile
 * and the profiles by key, each still in its written form.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ProfileConfiguration extends Dto
{
    /**
     * @param  array<string, mixed>  $override  the project's override of every profile, as written
     * @param  array<string, array<string, mixed>>  $profiles
     */
    public function __construct(
        public readonly int $revision = 0,
        public readonly array $override = [],
        public readonly array $profiles = [],
    ) {}

    /**
     * The project's override of every profile; none when the configuration gives none.
     */
    public function projectOverride(): PolicyOverride
    {
        return ProposedPolicyOverride::from($this->override)->toPolicyOverride();
    }
}
