<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('profiles_delete')]
#[Description('profiles.mcp.tools.delete.description')]
final class DeleteProfileTool extends CommandTool
{
    protected string $command = DeleteProfileCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()
                ->description(__('profiles.mcp.tools.delete.profile.description'))
                ->required(),
        ];
    }
}
