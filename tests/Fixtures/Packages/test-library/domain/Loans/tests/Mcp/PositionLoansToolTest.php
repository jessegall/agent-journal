<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Mcp;

use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Mcp\Tools\PositionLoansTool;
use Acme\TestLibrary\Loans\Tests\Support\SeedsLoans;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\ProjectsDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(PositionLoansTool::class)]
final class PositionLoansToolTest extends EngineTestCase
{
    use MigratesFixtures;
    use SeedsAccounts;
    use SeedsLoans;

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

    public function test_it_gives_a_line_for_a_held_loan(): void
    {
        $this->actingOwner();

        $loanId = $this->heldLoan($this->agentActor());

        JournalServer::tool(PositionLoansTool::class, ['loans' => [$loanId]])
            ->assertHasNoErrors()
            ->assertSee('Odes');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ShelvesDomain::class, LoansDomain::class, ProjectsDomain::class];
    }
}
