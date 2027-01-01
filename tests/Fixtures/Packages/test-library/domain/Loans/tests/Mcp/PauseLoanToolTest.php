<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Mcp;

use Acme\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Mcp\Tools\PauseLoanTool;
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

#[TestSubject(PauseLoanTool::class)]
final class PauseLoanToolTest extends EngineTestCase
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

        JournalServer::tool(PauseLoanTool::class, [
            'loan' => $loanId,
            'reason' => 'Lost',
        ])->assertHasNoErrors();

        $paused = Loan::query()->whereKey($loanId)->sole()->pause_reason->getOrElse('');

        JournalServer::tool(PauseLoanTool::class, ['loan' => $loanId])->assertHasNoErrors();

        $this->assertSame('Lost', $paused);
        $this->assertTrue(Loan::query()->whereKey($loanId)->sole()->pause_reason->isEmpty());
    }

    public function test_it_refuses_a_reason_that_is_too_long(): void
    {
        $this->actingOwner();

        $loanId = $this->loan();
        $reason = str_repeat('a', 201);

        JournalServer::tool(PauseLoanTool::class, [
            'loan' => $loanId,
            'reason' => $reason,
        ])->assertHasErrors();

        $this->assertTrue(Loan::query()->whereKey($loanId)->sole()->pause_reason->isEmpty());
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
