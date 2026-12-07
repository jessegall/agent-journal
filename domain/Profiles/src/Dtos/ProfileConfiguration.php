<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use Domain\Profiles\Support\BaseOverride;
use App\Sessions\Data\ProfileBase;
use App\Sessions\Support\StartProfileKey;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The top of a proposed profile configuration as it is written: its revision, the overrides per built-in base and the
 * profiles by key, each still in its written form.
 */
#[MapName(SnakeCaseMapper::class)]
final class ProfileConfiguration extends Dto
{
    /**
     * @param  array<string, ProposedPolicyOverride>  $baseOverrides  by the key of the built-in base they override
     * @param  array<string, array<string, mixed>>  $profiles
     */
    public function __construct(
        public readonly int $revision = 0,
        #[DataCollectionOf(ProposedPolicyOverride::class)]
        public readonly array $baseOverrides = [],
        public readonly array $profiles = [],
    ) {}

    /**
     * The project's override of each built-in base it names.
     *
     * @return list<BaseOverride>
     */
    public function toBaseOverrides(): array
    {
        $baseKeys = array_keys($this->baseOverrides);
        $bases = array_map(strval(...), $baseKeys);

        return array_map(fn (string $base) => $this->baseOverrideOf($base), $bases);
    }

    private function baseOverrideOf(string $base): BaseOverride
    {
        $profileBase = ProfileBase::of(StartProfileKey::fromString($base));

        return new BaseOverride($profileBase, $this->baseOverrides[$base]->toPolicyOverride());
    }
}
