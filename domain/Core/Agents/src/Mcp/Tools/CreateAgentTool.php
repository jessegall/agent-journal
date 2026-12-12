<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Drivers\DriverRegistry;
use App\Mcp\CommandTool;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use PhpOption\None;

#[Description('Makes an existing actor an agent, with a name and the next agent number.')]
final class CreateAgentTool extends CommandTool
{
    protected string $name = 'agents_create';

    public function __construct(private readonly DriverRegistry $drivers) {}

    /**
     * The arguments of the tool.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'actor' => $schema->string()->description('The id of the actor that becomes the agent.')->required(),
            'name' => $schema->string()->description('The agent\'s name.')->required(),
            'account' => $schema->string()->description('The id of the account the agent runs on.')->required(),
            'driver' => $schema->string()->description('The driver the agent runs on, such as claude.stream-json.')->required(),
            'model' => $schema->string()->description('The model the agent runs, such as sonnet.')->required(),
            'effort' => $schema->string()->description('The effort the agent runs at, such as medium.')->required(),
        ];
    }

    /**
     * Makes the command that creates the agent, on the driver stored under the key it names.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $data = CreateAgentData::validateAndCreate([
            'name' => $request->string('name')->toString(),
            'driver' => $this->drivers->classOf($request->string('driver')->toString()),
            'model' => $request->string('model')->toString(),
            'effort' => $request->string('effort')->toString(),
        ]);

        $participantId = $request->string('actor')->toString();

        $accountId = $request->string('account')->toString();

        return new CreateAgentCommand($participantId, $accountId, $data, None::create());
    }
}
