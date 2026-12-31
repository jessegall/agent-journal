<?php

declare(strict_types=1);

namespace Tests\Fixtures\ConfirmedActions;

use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Name;
use Tests\Fixtures\ConfirmedActions\Commands\ClearShelf\ClearShelfCommand;

/**
 * A tool of an agent for a command that asks a user for their password.
 */
#[Name('shelves_clear')]
final class ClearShelfTool extends CommandTool
{
    protected string $command = ClearShelfCommand::class;

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return ['shelf' => $schema->string()->required()];
    }
}
