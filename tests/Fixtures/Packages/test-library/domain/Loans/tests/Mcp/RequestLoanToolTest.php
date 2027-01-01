<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Mcp;

use Acme\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Mcp\Tools\RequestLoanTool;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use App\Mcp\JournalServer;
use Domain\Projects\ProjectsDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(RequestLoanTool::class)]
final class RequestLoanToolTest extends EngineTestCase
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

        $loanId = $this->loan();

        JournalServer::tool(RequestLoanTool::class, [
            'loan' => $loanId,
            'priority' => 40,
        ])->assertHasNoErrors();

        JournalServer::tool(RequestLoanTool::class, [
            'loan' => $loanId,
            'priority' => 51,
        ])->assertHasErrors();

        $loan = Loan::query()->whereKey($loanId)->sole();

        $this->assertTrue($loan->isNeeded());
        $this->assertSame(40, $loan->priority());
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
