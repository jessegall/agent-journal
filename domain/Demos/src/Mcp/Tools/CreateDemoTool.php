<?php

declare(strict_types=1);

namespace Domain\Demos\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Command;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Demos\Commands\CreateDemo\CreateDemoCommand;
use Domain\Demos\Data\MakeDemoData;
use Domain\Demos\Enums\DemoDataChoice;
use Domain\Demos\Exceptions\DemoRefused;
use Domain\Demos\Jobs\InstallDemoRuntime;
use Domain\Demos\Models\Demo;
use Domain\Demos\Resources\DemoResource;
use Domain\Demos\Support\DemoAccess;
use Domain\Demos\Support\DemoRuntime;
use Domain\Demos\Support\DemoSources;
use Domain\Demos\Support\MachineLimits;
use Domain\Projects\Models\Project;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Saves a commit of a project and runs it as a demo the user can open.
 */
#[Name('demos_create')]
#[UseWords('demos.mcp.tools.create.done')]
#[Policy(Project::class, Authorize::Update)]
#[Description('demos.mcp.tools.create.description')]
final class CreateDemoTool extends CommandTool
{
    protected string $command = CreateDemoCommand::class;

    public function __construct(
        private readonly CurrentActor $current,
        private readonly DemoAccess $access,
        private readonly DemoRuntime $runtime,
        private readonly MachineLimits $limits,
        private readonly DemoSources $sources,
        private readonly Dispatcher $jobs,
        #[Config('demos.is_available')]
        private readonly bool $isAvailable,
    ) {}

    /**
     * Checks and saves what the demo runs, before anything is written.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $data = MakeDemoData::validateAndCreate($request->only(['commit', 'name', 'file', 'service', 'port', 'data']));
        $projectId = $request->string('project')->toString();

        throw_unless($this->isAvailable, DemoRefused::notAvailable());

        $this->access->assertMayMake($this->current->actor(), $projectId);

        $image = $this->runtime->installed();

        if ($image->isEmpty()) {
            $this->jobs->dispatch(new InstallDemoRuntime());

            throw DemoRefused::imageUnavailable();
        }

        foreach ($this->limits->missing($image->get()->id) as $limit) {
            throw DemoRefused::missingLimit($limit);
        }

        $this->sources->save($projectId, $data->commit, $data->file);

        $sourceBytes = $this->sources->bytesOf($projectId, $data->commit);

        return new CreateDemoCommand($projectId, $data, $sourceBytes);
    }

    /**
     * Removes the copy of a refused demo, unless a demo of the commit is kept.
     */
    #[Override]
    protected function withdraw(Command $command): void
    {
        assert($command instanceof CreateDemoCommand);

        if (! Demo::isKept($command->projectId, $command->data->commit)) {
            $this->sources->remove($command->projectId, $command->data->commit);
        }
    }

    /**
     * The demo, how it stands and where it is opened and managed.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        assert($result instanceof DemoResource);

        $answer = [
            'demo' => $result->id,
            'state' => $result->state->value,
            'open' => "/demos/{$result->slug}/open",
            'manage' => "/demos/{$result->slug}",
        ];

        foreach ($result->failure as $failure) {
            $answer['why'] = __("demos.prompts.{$failure->value}", [
                'port' => $result->port,
                'limit' => $result->failureDetail->getOrElse(__('demos.limits.unknown')),
            ]);
        }

        return $answer;
    }

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $text = static fn (string $field) => $schema->string()
            ->description(__("demos.mcp.tools.create.{$field}.description"))
            ->required();

        return [
            'project' => $text('project'),
            'commit' => $text('commit'),
            'name' => $text('name'),
            'file' => $text('file'),
            'service' => $text('service'),
            'port' => $schema->integer()->description(__('demos.mcp.tools.create.port.description'))->required(),
            'data' => $schema->string()->enum(array_column(DemoDataChoice::cases(), 'value'))
                ->description(__('demos.mcp.tools.create.data.description')),
        ];
    }
}
