<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Loans\Tests;

use App\Engine\Domains\NavigationRow;
use Extension\TestLibrary\Loans\Http\LoanRows;
use Extension\TestLibrary\Loans\LedgerOnShelfOpening;
use Extension\TestLibrary\Loans\LoansDomain;
use Extension\TestLibrary\Loans\Models\Loan;
use Extension\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Extension\TestLibrary\Shelves\Data\CreateShelfData;
use Extension\TestLibrary\Shelves\Http\ShelfRows;
use Extension\TestLibrary\Shelves\ShelvesDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(LedgerOnShelfOpening::class)]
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
        $this->migrateFixtures(new LoansDomain()->migrations());
    }

    public function test_a_new_shelf_has_its_ledger_at_once_and_the_menu_shows_it_under_the_shelf(): void
    {
        $actor = $this->actor();

        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));

        $this->assertSame([$shelf->id], Loan::query()->pluck('shelf_id')->all());

        $rows = new ShelfRows()->rowsFor($actor);
        $shown = new LoanRows()->additionsFor($actor, $rows)->appliedTo($rows);

        $this->assertSame(1, $shown[0]->count->get());
        $this->assertSame([__('test_library_loans.ledger')], array_map(
            static fn (NavigationRow $row): string => $row->label,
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
