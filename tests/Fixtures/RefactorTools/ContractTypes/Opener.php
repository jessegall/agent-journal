<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ContractTypes\Openers;

use Spatie\LaravelData\Attributes\FromContainer;
use Illuminate\Contracts\Container\Container;
use Tests\Fixtures\RefactorTools\ContractTypes\Shelf;

/**
 * Opens a shelf.
 */
final readonly class Opener
{
    #[FromContainer(Shelf::class)]
    public Shelf $shelf;

    public function shelf(): Shelf
    {
        return new Shelf();
    }

    public function made(Container $container): string
    {
        return $container->make(Shelf::class)->title();
    }
}
