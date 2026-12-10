<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Declarations\Data;

use App\Deprecated\Shell\Dtos\DeclaredProposal;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use App\Deprecated\Shell\Declarations\Data\RuleDeclaration;

/**
 * A declaration file after its fields were validated: the declarations it holds, in order.
 *
 * @deprecated
 */
final class RuleDeclarationFile extends Data
{
    /**
     * @param  list<RuleDeclaration>  $declarations
     */
    public function __construct(
        #[DataCollectionOf(RuleDeclaration::class)]
        public readonly array $declarations,
    ) {}

    /**
     * @return list<DeclaredProposal>
     */
    public function toProposals(): array
    {
        return array_map(
            fn (RuleDeclaration $declaration) => $declaration->toProposal(),
            $this->declarations,
        );
    }
}
