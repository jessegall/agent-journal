<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Mcp;

use Acme\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Mcp\Tools\IndexLoansTool;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use App\Mcp\JournalServer;
use Domain\Projects\ProjectsDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(IndexLoansTool::class)]
final class IndexLoansToolTest extends EngineTestCase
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

    public function test_it_answers_for_a_loan(): void
    {
        $this->actingOwner();

        $this->loan();

        JournalServer::tool(IndexLoansTool::class, ['filter' => 'free'])->assertHasNoErrors()->assertDontSee('Odes');
        JournalServer::tool(IndexLoansTool::class, [])->assertHasNoErrors()->assertSee('Odes');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ShelvesDomain::class, LoansDomain::class, ProjectsDomain::class];
    }

    /**
     * The id of a loan nobody asked to have returned.
     */
    private function loan(): string
    {
        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));

        return $this->dispatch(new CreateLoanCommand(CreateLoanData::new($shelf->id, 'Odes')))->id;
    }
}
