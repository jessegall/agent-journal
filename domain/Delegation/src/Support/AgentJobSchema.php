<?php

declare(strict_types=1);

namespace Domain\Delegation\Support;

use App\Engine\Drivers\Accounts\PresentProviders;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverModel;
use Domain\Projects\Enums\WorkspaceMode;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;

/**
 * The arguments that describe one job for a child agent, the same for a tool that starts one and a tool that starts many.
 */
final readonly class AgentJobSchema
{
    public function __construct(private PresentProviders $providers) {}

    /**
     * What a job is and who does it.
     *
     * @param  JsonSchema  $schema
     * @return array<string, Type>
     */
    public function ofJob(JsonSchema $schema): array
    {
        return [
            'role' => $schema->string()->description(__('delegation.mcp.tools.dispatch.role'))->required(),
            'work' => $schema->string()->description(__('delegation.mcp.tools.dispatch.work'))->required(),
            'requestKey' => $schema->string()->description(__('delegation.mcp.tools.dispatch.key')),
            'task' => $schema->string()->description(__('delegation.mcp.tools.dispatch.task')),
        ];
    }

    /**
     * What the agent of a job runs on and where it works, which several jobs can share.
     *
     * @param  JsonSchema  $schema
     * @return array<string, Type>
     */
    public function ofPlace(JsonSchema $schema): array
    {
        $modes = array_column(WorkspaceMode::cases(), 'value');
        $present = $this->providers->named();
        $providers = array_map(static fn (AccountProvider $provider): string => $provider->key(), $present);

        return [
            'provider' => $schema->string()
                ->enum($providers)
                ->description(__('delegation.mcp.tools.dispatch.provider')),
            'model' => $schema->string()->description($this->modelWords($present)),
            'effort' => $schema->string()->description(__('delegation.mcp.tools.dispatch.effort')),
            'image' => $schema->string()->description(__('delegation.mcp.tools.dispatch.image')),
            'workspaceMode' => $schema->string()->enum($modes)->description(__('delegation.mcp.tools.dispatch.mode')),
            'machine' => $schema->string()->description(__('delegation.mcp.tools.dispatch.machine')),
            'commit' => $schema->string()->description(__('delegation.mcp.tools.dispatch.commit')),
            'project' => $schema->string()->description(__('delegation.mcp.tools.dispatch.project')),
        ];
    }

    /**
     * What the model is, with the models of the providers.
     *
     * @param  list<AccountProvider>  $providers
     * @return string
     */
    private function modelWords(array $providers): string
    {
        $models = [];

        foreach ($providers as $provider) {
            $keys = array_map(static fn (DriverModel $model): string => $model->key(), $provider->models()->all());
            $models = [...$models, ...$keys];
        }

        return __('delegation.mcp.tools.dispatch.model', ['models' => implode(', ', $models)]);
    }
}
