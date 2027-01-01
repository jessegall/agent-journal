<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests;

use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Mcp\Tools\AddLoanTool;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use App\Mcp\JournalServer;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(AddLoanTool::class)]
final class AddLoanToolTest extends EngineTestCase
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

    public function test_it_lends_a_book_from_the_shelf_it_names(): void
    {
        $this->actor();

        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));

        JournalServer::tool(AddLoanTool::class, [
            'shelf' => $shelf->id,
            'title' => 'Odes',
        ])->assertHasNoErrors();

        $this->assertTrue(Loan::query()->where('shelf_id', $shelf->id)->where('title', 'Odes')->exists());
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
