<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Loans\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Extension\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Extension\TestLibrary\Loans\Data\CreateLoanData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('test_library_loans_add')]
#[Description('test_library_loans.tools.add.description')]
final class AddLoanTool extends CommandTool
{
    protected string $command = CreateLoanCommand::class;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'shelf' => $schema->string()->description(__('test_library_loans.tools.add.shelf'))->required(),
            'title' => $schema->string()->description(__('test_library_loans.tools.add.title'))->required(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        return __('core.mcp.command_tool.done');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $shelf = $request->string('shelf')->toString();

        return new CreateLoanCommand(CreateLoanData::new($shelf, $request->string('title')->toString()));
    }
}
