<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Commands\LearnShellClassification\LearnShellClassificationCommand;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name(self::NAME)]
#[UseWords('core.mcp.tools.learn_shell_classification.done')]
#[Description('core.mcp.tools.learn_shell_classification.description')]
final class LearnShellClassificationTool extends CommandTool
{
    /**
     * The name.
     */
    public const string NAME = 'shell_classifications_create';

    protected string $command = LearnShellClassificationCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $actions = array_column(Action::cases(), 'value');

        return [
            'segment' => $schema->string()
                ->description(__('core.mcp.tools.learn_shell_classification.segment.description'))
                ->required(),
            'actions' => $schema->array()
                ->items($schema->string()->enum($actions))
                ->description(__('core.mcp.tools.learn_shell_classification.actions.description'))
                ->required(),
        ];
    }
}
