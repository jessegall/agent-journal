<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Commands\LearnShellClassification\LearnShellClassificationCommand;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Classifies a shell command the journal could not classify: give the command as the journal showed it and every action it takes. The journal then knows every command of its shape.')]
final class LearnShellClassificationTool extends CommandTool
{
    public const string NAME = 'shell_classifications_create';

    protected string $name = self::NAME;

    protected string $command = LearnShellClassificationCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $actions = array_column(Action::cases(), 'value');

        return [
            'segment' => $schema->string()->description('The command as the journal showed it.')->required(),
            'actions' => $schema->array()
                ->items($schema->string()->enum($actions))
                ->description('Every action the command takes; none for one that reads, writes and runs nothing.')
                ->required(),
        ];
    }
}
