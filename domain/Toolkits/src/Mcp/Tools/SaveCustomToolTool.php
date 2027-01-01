<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Engine\Options\Option;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Commands\ProposeImageTool\ProposeImageToolCommand;
use Domain\Toolkits\Models\ToolkitImage;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[RequiresSkill('toolkits')]
#[Name('toolkit_images_add_tool')]
#[Policy(ToolkitImage::class, Authorize::Read)]
#[Description('toolkits.mcp.tools.images_add_tool.description')]
final class SaveCustomToolTool extends CommandTool
{
    protected string $command = ProposeImageToolCommand::class;

    public function __construct(private readonly ToolkitDrafter $drafter) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'image' => $schema->string()->description(__('toolkits.mcp.tools.images_add_tool.image'))->required(),
            'name' => $schema->string()->description(__('toolkits.mcp.tools.images_add_tool.name'))->required(),
            'lines' => $schema->string()->description(__('toolkits.mcp.tools.images_add_tool.lines'))->required(),
            'check' => $schema->string()->description(__('toolkits.mcp.tools.images_add_tool.check'))->required(),
            'reason' => $schema->string()->description(__('toolkits.mcp.tools.images_add_tool.reason'))->required(),
            'toolkit' => $schema->string()->description(__('toolkits.mcp.tools.images_add_tool.toolkit')),
        ];
    }

    /**
     * The command; refused when it changes a custom toolkit the agent may not change.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        foreach (Option::fromValue($request->string('toolkit')->toString())->filter(filled(...)) as $name) {
            $toolkit = $this->drafter->entryNamed($name);

            $this->gate()->authorize(Authorize::Update, $toolkit);
        }

        return parent::commandFor($request);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function outputOf(mixed $result): string
    {
        return __('toolkits.mcp.tools.images_add_tool.proposed');
    }
}
