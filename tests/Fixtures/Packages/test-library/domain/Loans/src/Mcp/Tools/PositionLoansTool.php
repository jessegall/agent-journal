<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Mcp\Tools;

use Acme\TestLibrary\Loans\Support\LoanPositionWriter;
use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\JournalTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[ToolUse(ToolType::Read)]
#[Name('test_library_loans_position')]
#[Description('test_library_loans.tools.position.description')]
final class PositionLoansTool extends JournalTool
{
    /**
     * Says for each loan how much its agent does first.
     */
    public function handle(Request $request, LoanPositionWriter $positions): Response
    {
        $request->validate([
            'loans' => ['required', 'array', 'max:100'],
            'loans.*' => ['string'],
        ]);

        $lines = $positions->linesFor(array_values($request->array('loans')));

        return Response::text(implode("\n", $lines));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'loans' => $schema->array()->items($schema->string())
                ->description(__('test_library_loans.tools.position.loans'))
                ->required(),
        ];
    }
}
