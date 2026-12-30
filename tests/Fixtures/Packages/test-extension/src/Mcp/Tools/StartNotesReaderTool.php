<?php

declare(strict_types=1);

namespace Domain\TestExtension\Mcp\Tools;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Mcp\Attributes\StartsAgent;
use App\Mcp\CommandTool;
use Domain\Delegation\DelegationDomain;
use Domain\TestExtension\Commands\StartNotesReader\StartNotesReaderCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[StartsAgent]
#[Name('test_notes_start_reader')]
#[RequiresOptionalDomain(DelegationDomain::class)]
#[Description('test_extension.tools.start_reader.description')]
final class StartNotesReaderTool extends CommandTool
{
    protected string $command = StartNotesReaderCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()->description(__('test_extension.tools.start_reader.profile'))->required(),
            'question' => $schema->string()->description(__('test_extension.tools.start_reader.question'))->max(2000)->required(),
        ];
    }
}
