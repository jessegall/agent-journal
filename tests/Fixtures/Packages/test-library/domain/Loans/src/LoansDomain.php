<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Loans;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Settings\SettingDeclaration;
use Extension\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Extension\TestLibrary\Loans\Http\LoanRows;
use Extension\TestLibrary\Loans\Http\Pages\LoansIndexPage;
use Extension\TestLibrary\Loans\Mcp\Tools\AddLoanTool;
use Extension\TestLibrary\Loans\Models\Loan;
use Extension\TestLibrary\Shelves\ShelvesDomain;
use Override;

/**
 * Loans of the test library.
 */
#[Registers(
    models: ['test_library_loan' => Loan::class],
    commands: [CreateLoanCommand::class],
    tools: [AddLoanTool::class],
    pages: [LoansIndexPage::class],
    extensions: [LedgerOnShelfOpening::class, LoanRows::class],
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
        return new DependencyDeclaration(required: [ShelvesDomain::class]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [];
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
