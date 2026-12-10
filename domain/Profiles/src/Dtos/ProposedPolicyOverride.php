<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use Domain\Profiles\Support\PolicyOverride;
use Domain\Profiles\Support\RootRule;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The policy override fields of a proposed profile or base override, as the proposal writes them.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ProposedPolicyOverride extends Dto
{
    /**
     * @param  list<string>  $allowPaths
     * @param  list<string>  $removePaths
     * @param  list<ProposedOperation>  $allowOperations
     * @param  list<string>  $removeOperations
     * @param  list<string>  $denyOperations
     */
    public function __construct(
        public readonly array $allowPaths = [],
        public readonly array $removePaths = [],
        #[DataCollectionOf(ProposedOperation::class)]
        public readonly array $allowOperations = [],
        public readonly array $removeOperations = [],
        public readonly array $denyOperations = [],
    ) {}

    public function toPolicyOverride(): PolicyOverride
    {
        $allowPaths = array_map(RootRule::parse(...), $this->allowPaths);
        $removePaths = array_map(RootRule::parse(...), $this->removePaths);

        $allowOperations = array_map(
            fn (ProposedOperation $operation) => $operation->toOperationRule(),
            $this->allowOperations,
        );

        return new PolicyOverride(
            $allowPaths,
            $removePaths,
            $allowOperations,
            $this->removeOperations,
            $this->denyOperations,
        );
    }
}
