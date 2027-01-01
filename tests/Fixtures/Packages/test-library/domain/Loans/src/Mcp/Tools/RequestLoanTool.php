<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Mcp\Tools;

use Acme\TestLibrary\Loans\Commands\RequestLoan\RequestLoanCommand;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('test_library_loans_request')]
#[Policy(Loan::class, Authorize::Update)]
#[Description('test_library_loans.tools.request.description')]
final class RequestLoanTool extends CommandTool
{
    protected string $command = RequestLoanCommand::class;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'loan' => $schema->string()->description(__('test_library_loans.tools.request.loan'))->required(),
            'priority' => $schema->integer()->description(__('test_library_loans.tools.request.priority')),
        ];
    }
}
