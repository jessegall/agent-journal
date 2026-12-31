<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Support\SharedProjectsFolder;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('projects_create')]
#[Description('projects.mcp.tools.create.description')]
final class CreateProjectTool extends CommandTool
{
    protected string $command = CreateProjectCommand::class;

    public function __construct(private readonly SharedProjectsFolder $folders) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description(__('projects.mcp.tools.create.name.description'))->required(),
            'folder' => $schema->string()->description(__('projects.mcp.tools.create.folder.description')),
            'remote' => $schema->string()->description(__('projects.mcp.tools.create.remote.description')),
            'branch' => $schema->string()->description(__('projects.mcp.tools.create.branch.description')),
            'startsRepository' => $schema->boolean()
                ->description(__('projects.mcp.tools.create.startsRepository.description')),
        ];
    }

    /**
     * The command of the arguments; a folder is refused, naming the other ways, where the server's folders cannot be used.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        if ($request->filled('folder') && ! $this->folders->availability()->isAvailable) {
            throw ProjectRefused::folderRefusedToAgent();
        }

        return parent::commandFor($request);
    }
}
