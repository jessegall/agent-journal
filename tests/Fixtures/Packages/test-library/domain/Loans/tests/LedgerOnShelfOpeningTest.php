<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests;

use Acme\TestLibrary\Loans\Http\LoanNavigationExtension;
use Acme\TestLibrary\Loans\LedgerOnShelfOpening;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\Http\ShelfNavigationBuilder;
use Acme\TestLibrary\Shelves\Http\ShelfNavigationSource;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use App\Engine\Domains\NavigationRow;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(LedgerOnShelfOpening::class)]
final class LedgerOnShelfOpeningTest extends EngineTestCase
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
        $this->migrateFixtures(new LoansDomain()->migrations());
    }

    public function test_a_new_shelf_has_its_ledger_at_once_and_the_menu_shows_it_under_the_shelf(): void
    {
        $actor = $this->actor();

        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));

        $this->assertSame([$shelf->id], Loan::query()->pluck('shelf_id')->all());

        $items = new ShelfNavigationSource(new ShelfNavigationBuilder())->rowsFor($actor);
        $shown = new LoanNavigationExtension()->additionsFor($actor, $items)->appliedTo($items);

        $this->assertSame(1, $shown[0]->count->get());

        $this->assertSame([__('test_library_loans.ledger')], array_map(
            static fn (NavigationRow $item): string => $item->label,
            $shown[0]->rows,
        ));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ShelvesDomain::class, LoansDomain::class];
    }
}
