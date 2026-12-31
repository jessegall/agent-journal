<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Tests;

use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use App\Engine\Bus\Contracts\CommandBus;
use Illuminate\Contracts\Foundation\Application;
use Override;
use Tests\Support\Extensions\SeedsExtensionRecords;

/**
 * A shelf the walk opens its pages with.
 */
final readonly class ShelfSeeder implements SeedsExtensionRecords
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function seed(Application $app): array
    {
        $app->make(CommandBus::class)->dispatch(new CreateShelfCommand(CreateShelfData::new('Atlases')));

        return [];
    }
}
