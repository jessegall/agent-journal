<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests;

use Acme\TestLibrary\Loans\Commands\OpenShelfLedger\OpenShelfLedgerCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(OpenShelfLedgerCommand::class)]
final class OpenShelfLedgerTest extends EngineTestCase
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

    public function test_the_ledger_is_a_loan_of_its_shelf(): void
    {
        $this->actor();

        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));

        $ledger = $this->dispatch(new OpenShelfLedgerCommand(CreateLoanData::new($shelf->id, 'Ledger')));

        $this->assertSame($shelf->id, $ledger->shelfId);
        $this->assertSame('Ledger', $ledger->title);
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
