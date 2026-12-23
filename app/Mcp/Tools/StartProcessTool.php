<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Engine\Options\Option;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Enums\ProcessType;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('processes_start')]
#[Description('core.mcp.tools.start_process.description')]
final class StartProcessTool extends CommandTool
{
    protected string $command = CreateBackgroundProcessCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description(__('core.mcp.tools.start_process.name.description'))->required(),
            'command' => $schema->string()
                ->description(__('core.mcp.tools.start_process.command.description'))
                ->required(),
            'type' => $schema->string()
                ->enum(ProcessType::class)
                ->description(__('core.mcp.tools.start_process.type.description'))
                ->required(),
        ];
    }

    /**
     * The command with what the request says about itself, so a process of a native child is known as its own.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        // An agent that started before the type existed does not see it in the tool: the refusal tells it what to add.
        $request->validate(['type' => ['required']], ['type.required' => __('core.mcp.tools.start_process.type.missing')]);

        return new CreateBackgroundProcessCommand(CreateBackgroundProcessData::from($request), Option::fromValue($request->meta()));
    }
}
