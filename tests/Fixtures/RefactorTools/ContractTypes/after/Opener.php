<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ContractTypes\Openers;

use Spatie\LaravelData\Attributes\FromContainer;
use Illuminate\Contracts\Container\Container;
use Tests\Fixtures\RefactorTools\ContractTypes\Shelf;
use Tests\Fixtures\RefactorTools\ContractTypes\Contracts\BookHolder;

/**
 * Opens a shelf.
 */
final readonly class Opener
{
    #[FromContainer(BookHolder::class)]
    public BookHolder $shelf;

    public function shelf(): BookHolder
    {
        return new Shelf();
    }

    public function made(Container $container): string
    {
        return $container->make(BookHolder::class)->title();
    }
}
