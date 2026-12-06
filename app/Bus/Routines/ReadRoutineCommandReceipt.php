<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Models\RoutineCommandReceipt;
use App\Resolvers\Bus\RoutineCommandReceiptResolver;
use App\Resolvers\Bus\Scopes\RoutineReceiptScope;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(RoutineCommandReceipt::class, [
    new RoutineReceiptScope(new EntryValue('identity')),
])]

// ----------[ Class ]----------

final readonly class ReadRoutineCommandReceipt
{
    /**
     * @param  RoutineCommandReceiptResolver<Option<RoutineCommandReceipt>>  $receipt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::OPTION), Locked]
        private RoutineCommandReceiptResolver $receipt,

    ) {}

    /**
     * @return Option<RoutineCommandReceipt>
     */
    public function read(): Option
    {
        return $this->entry->resolve();
    }
}
