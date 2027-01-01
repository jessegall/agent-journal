<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Tests;

use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\Http\Pages\ShelvesIndexPage;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(ShelvesIndexPage::class)]
final class ShelvesIndexPageTest extends EngineTestCase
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

    public function test_the_page_lists_the_shelves(): void
    {
        $this->actor();

        $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));

        $this->get(route('test-library.shelves'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->has('results.items', 1)
            ->etc());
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
