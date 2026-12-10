<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Enums\MemoryStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Changes a memory; what is left out stays.')]
final class UpdateMemoryTool extends CommandTool
{
    protected string $name = 'memories_update';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'memory' => $schema->string()->description('The id of the memory.')->required(),
            'text' => $schema->string()->description('What to keep, in one or two plain sentences.'),
            'weight' => $schema->integer()->description('How long it lasts, from 1 to 9.'),
            'status' => $schema->string()->enum(MemoryStatus::class)->description('The new status.'),
        ];
    }

    /**
     * Builds the command that updates the memory.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $changes = $request->only(['text', 'weight', 'status']);
        $data = UpdateMemoryData::validateAndCreate($changes);

        return new UpdateMemoryCommand($actor->getKey(), $request->string('memory')->toString(), $data);
    }
}
