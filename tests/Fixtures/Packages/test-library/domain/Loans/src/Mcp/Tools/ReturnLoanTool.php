<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Mcp\Tools;

use Acme\TestLibrary\Loans\Commands\ReturnLoan\ReturnLoanCommand;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('test_library_loans_return')]
#[Description('test_library_loans.tools.return.description')]
#[Policy(Loan::class, Authorize::Read)]
final class ReturnLoanTool extends CommandTool
{
    protected string $command = ReturnLoanCommand::class;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'loan' => $schema->string()->description(__('test_library_loans.tools.return.loan'))->required(),
        ];
    }
}
