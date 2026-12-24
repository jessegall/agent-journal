<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Authorization\Authorize;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Mcp\JournalTool;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Data\IntegrationDefinitionData;
use Domain\Integrations\Data\SignInChoiceData;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\OpenApi\SpecificationWriter;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('integration_definitions_read')]
#[Description('integrations.mcp.tools.read_definition.description')]
final class ReadIntegrationDefinitionTool extends JournalTool
{
    /**
     * The most keys one response lists.
     */
    private const int KEY_LIMIT = 200;

    /**
     * The most actions one response shows whole.
     */
    private const int ACTION_LIMIT = 20;

    public function __construct(
        private readonly Gate $gate,
        private readonly CurrentActor $current,
        private readonly SpecificationWriter $specs,
    ) {}

    /**
     * How the integration is set up, with the kind of its sign-in and never a value of it; one the agent may not use is
     * not found.
     */
    public function handle(Request $request): Response
    {
        $account = IntegrationAccount::query()->described()
            ->whereKey($request->string('integration')->toString())
            ->option()
            ->filter($this->isUsable(...));

        return $account
            ->map(fn (IntegrationAccount $found): Response => $this->responseOf($found, $request))
            ->getOrCall(static fn (): Response => Response::error(__('core.policy.unavailable')));
    }

    /**
     * Whether the agent may use the integration.
     */
    private function isUsable(IntegrationAccount $account): bool
    {
        return $this->gate->forUser($this->current->actor())->allows(Authorize::Use, $account);
    }

    /**
     * The set-up of the integration, with the keys of its actions or the actions that were named.
     */
    private function responseOf(IntegrationAccount $account, Request $request): Response
    {
        $definition = $account->describedDefinition();
        $actions = array_column($definition->actions, null, 'key');
        $keys = array_values(array_filter($request->array('actions'), is_string(...)));
        $unknown = array_diff($keys, array_keys($actions));

        if ($unknown !== []) {
            return Response::error(__('integrations.mcp.tools.read_definition.unknown', [
                'keys' => implode(', ', $unknown),
            ]));
        }

        if (count($keys) > self::ACTION_LIMIT) {
            return Response::error(__('integrations.mcp.tools.read_definition.too_many', [
                'limit' => self::ACTION_LIMIT,
            ]));
        }

        $facts = [
            'external' => true,
            'integration' => $account->id,
            'name' => $account->service_name,
            'version' => $account->version,
            'address' => $definition->destination,
            'signIn' => self::signInOf($definition),
            'count' => count($actions),
        ];

        if ($keys === []) {
            $from = max(0, $request->integer('from'));

            $facts['actions'] = array_slice(array_keys($actions), $from, self::KEY_LIMIT);

            return Response::json($facts);
        }

        $named = array_values(array_intersect_key($actions, array_flip($keys)));

        return Response::json([...$facts, ...$this->setUpOf($facts['name'], $definition, $named)]);
    }

    /**
     * The kind of sign-in the service wants, in words.
     */
    private static function signInOf(IntegrationDefinitionData $definition): string
    {
        return Option::fromValue($definition->signIn)
            ->map(static fn (array $credentials): string => SignInChoiceData::of($credentials)->label())
            ->getOrElse(__('integrations.sign_in_types.none'));
    }

    /**
     * The actions as OpenAPI, or as the tools they are at an MCP server.
     *
     * @param  string  $name
     * @param  IntegrationDefinitionData  $definition
     * @param  list<IntegrationActionData>  $actions
     * @return array<string, mixed>
     */
    private function setUpOf(string $name, IntegrationDefinitionData $definition, array $actions): array
    {
        if ($definition->source->is(IntegrationSource::OpenApi)) {
            return ['openapi' => $this->specs->write($name, $definition, $actions)];
        }

        return ['tools' => array_map(static fn (IntegrationActionData $action): array => [
            'name' => $action->target,
            'description' => $action->description->getOrElse($action->label),
            'inputSchema' => $action->inputSchema(),
        ], $actions)];
    }

    /**
     * The integration, the actions to show whole, and how many keys to leave out from the start.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'integration' => $schema->string()
                ->description(__('integrations.mcp.tools.read_definition.integration.description'))
                ->required(),
            'actions' => $schema->array()
                ->items($schema->string())
                ->description(__('integrations.mcp.tools.read_definition.actions.description')),
            'from' => $schema->integer()
                ->description(__('integrations.mcp.tools.read_definition.from.description')),
        ];
    }
}
