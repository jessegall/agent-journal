<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans;

use Acme\TestLibrary\Loans\Commands\BeginLoanStart\BeginLoanStartCommand;
use Acme\TestLibrary\Loans\Commands\CancelLoanRequest\CancelLoanRequestCommand;
use Acme\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Acme\TestLibrary\Loans\Commands\GiveLoan\GiveLoanCommand;
use Acme\TestLibrary\Loans\Commands\GrantLoan\GrantLoanCommand;
use Acme\TestLibrary\Loans\Commands\OpenShelfLedger\OpenShelfLedgerCommand;
use Acme\TestLibrary\Loans\Commands\PauseLoan\PauseLoanCommand;
use Acme\TestLibrary\Loans\Commands\PullBackLoan\PullBackLoanCommand;
use Acme\TestLibrary\Loans\Commands\ReleaseLoansOf\ReleaseLoansOfCommand;
use Acme\TestLibrary\Loans\Commands\ReleaseLoanStart\ReleaseLoanStartCommand;
use Acme\TestLibrary\Loans\Commands\RequestLoan\RequestLoanCommand;
use Acme\TestLibrary\Loans\Commands\ReturnLoan\ReturnLoanCommand;
use Acme\TestLibrary\Loans\Commands\SettleLoan\SettleLoanCommand;
use Acme\TestLibrary\Loans\Commands\StartForLoan\StartForLoanCommand;
use Acme\TestLibrary\Loans\Http\LoanNavigationExtension;
use Acme\TestLibrary\Loans\Http\Pages\LoansIndexPage;
use Acme\TestLibrary\Loans\Listeners\NoteLoansNobodyCanTake;
use Acme\TestLibrary\Loans\Listeners\ReleaseLoansOfGoneAgent;
use Acme\TestLibrary\Loans\Mcp\Tools\AddLoanTool;
use Acme\TestLibrary\Loans\Mcp\Tools\IndexLoansTool;
use Acme\TestLibrary\Loans\Mcp\Tools\PauseLoanTool;
use Acme\TestLibrary\Loans\Mcp\Tools\PositionLoansTool;
use Acme\TestLibrary\Loans\Mcp\Tools\RequestLoanTool;
use Acme\TestLibrary\Loans\Mcp\Tools\ReturnLoanTool;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Loans\States\LoanGoalState;
use Acme\TestLibrary\Loans\States\LoansRootState;
use Acme\TestLibrary\Loans\Support\LoanGoalSource;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use App\Engine\Data\ExtensionIcon;
use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\AgentDismissed;
use Domain\Core\Agents\Events\AgentUpdated;
use Domain\Projects\ProjectsDomain;
use Override;

/**
 * Loans of the test library.
 */
#[Registers(
    models: ['test_library_loan' => Loan::class],
    commands: [
        BeginLoanStartCommand::class,
        CreateLoanCommand::class,
        GiveLoanCommand::class,
        GrantLoanCommand::class,
        OpenShelfLedgerCommand::class,
        PauseLoanCommand::class,
        ReleaseLoanStartCommand::class,
        ReleaseLoansOfCommand::class,
        RequestLoanCommand::class,
        ReturnLoanCommand::class,
        SettleLoanCommand::class,
        StartForLoanCommand::class,
        PullBackLoanCommand::class,
        CancelLoanRequestCommand::class,
    ],
    tools: [
        AddLoanTool::class,
        IndexLoansTool::class,
        PauseLoanTool::class,
        PositionLoansTool::class,
        RequestLoanTool::class,
        ReturnLoanTool::class,
    ],
    states: [LoansRootState::class, LoanGoalState::class],
    pages: [LoansIndexPage::class],
    extensions: [LedgerOnShelfOpening::class, LoanGoalSource::class, LoanNavigationExtension::class],
)]
final readonly class LoansDomain implements Domain
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('test_library_loans.domain.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('test_library_loans.domain.description');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: [ShelvesDomain::class, AgentsDomain::class, ProjectsDomain::class]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [
            AgentDeleted::class => [ReleaseLoansOfGoneAgent::class, NoteLoansNobodyCanTake::class],
            AgentDismissed::class => [ReleaseLoansOfGoneAgent::class, NoteLoansNobodyCanTake::class],
            AgentUpdated::class => [NoteLoansNobodyCanTake::class],
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function routes(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settings(): array
    {
        return [
            SettingDeclaration::switch(
                LoanGoalSource::AGENTS_CHOOSE,
                __('test_library_loans.settings.agents_choose'),
                __('test_library_loans.settings.agents_choose_line'),
                SettingGroup::Domain,
            ),
            SettingDeclaration::number(
                'test_library.loan_days',
                __('test_library_loans.settings.loan_days'),
                __('test_library_loans.settings.loan_days_line'),
                14,
                __('test_library_loans.settings.days'),
            ),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem(
            'test-library.loans',
            __('test_library_loans.navigation.label'),
            new ExtensionIcon('test-library:shelf'),
        ));
    }
}
