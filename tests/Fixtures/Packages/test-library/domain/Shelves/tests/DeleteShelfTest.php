<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Tests;

use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Commands\DeleteShelf\DeleteShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\Models\Shelf;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(DeleteShelfCommand::class)]
final class DeleteShelfTest extends EngineTestCase
{
    use MigratesFixtures;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new ShelvesDomain()->migrations());
    }

    public function test_a_deleted_shelf_is_gone(): void
    {
        $this->actor();

        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));

        $this->dispatch(new DeleteShelfCommand($shelf->id));

        $this->assertFalse(Shelf::query()->whereKey($shelf->id)->exists());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ShelvesDomain::class];
    }
}
