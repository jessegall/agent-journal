<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Tests;

use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(CreateShelfCommand::class)]
final class CreateShelfTest extends EngineTestCase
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

    public function test_a_shelf_belongs_to_the_actor_that_creates_it(): void
    {
        $actor = $this->actor();

        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));

        $this->assertSame('Poetry', $shelf->title);
        $this->assertSame($actor->actorId(), $shelf->actorId);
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
