<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Profiles\Models\Profile;
use Domain\Toolkits\Commands\RetryToolkitBuild\RetryToolkitBuildCommand;
use Domain\Toolkits\Data\RetryToolkitBuildData;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Images\AppliedBuildReader;
use Domain\Toolkits\Models\ToolkitSelection;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('toolkits.mcp.tools.retry.description')]
final class RetryToolkitBuildTool extends CommandTool
{
    protected string $name = 'toolkit_builds_retry';

    protected string $command = RetryToolkitBuildCommand::class;

    public function __construct(private readonly AppliedBuildReader $builds) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()->description(__('toolkits.mcp.tools.retry.profile'))->required(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $profileId = $this->recordIdIn($request, 'profile', Profile::class);
        $selection = ToolkitSelection::query()->forProfile($profileId)->active()->option();
        $build = $this->builds->newestOf($selection)->getOrThrow(ToolkitRefused::noBuild());

        return new RetryToolkitBuildCommand($build->id, RetryToolkitBuildData::from($request));
    }
}
