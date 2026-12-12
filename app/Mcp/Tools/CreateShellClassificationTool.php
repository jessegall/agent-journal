<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Commands\CreateShellClassification\CreateShellClassificationCommand;
use App\Engine\Shell\Data\CreateShellClassificationData;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Classifies a shell command the journal could not classify: give the command as the journal showed it and every action it takes. The journal then knows every command of its shape.')]
final class CreateShellClassificationTool extends CommandTool
{
    public const string NAME = 'shell_classifications_create';

    protected string $name = self::NAME;

    /**
     * The arguments of the tool.
     */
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

    /**
     * Makes the command that keeps the classification.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $data = CreateShellClassificationData::from($request->all());

        return new CreateShellClassificationCommand($actor->getKey(), $data);
    }
}
