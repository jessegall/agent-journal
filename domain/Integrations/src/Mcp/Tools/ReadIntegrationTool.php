<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Mcp\Attributes\SensitiveTool;
use App\Mcp\JournalTool;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\IntegrationItem;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Support\IntegrationClient;
use Domain\Integrations\Support\IntegrationListReader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[SensitiveTool]
#[Name('integrations_read')]
#[Description('integrations.mcp.tools.read.description')]
final class ReadIntegrationTool extends JournalTool
{
    /**
     * The arguments the tool takes.
     */
    private const array ARGUMENTS = ['operation', 'words'];

    /**
     * The most characters the words hold.
     */
    private const int WORDS_CHARACTER_LIMIT = 100;

    /**
     * How a read is named: the service's key, a dot and the list's key.
     */
    private const string OPERATION = '/\A([a-z][a-z0-9_]{0,31})\.([a-z][a-z0-9_]{0,31})\z/';

    public function __construct(private readonly IntegrationRegistry $services) {}

    /**
     * The first items of the named list, read with the agent's own account, that hold the words; marked as text from
     * outside the journal.
     */
    public function handle(Request $request, CurrentActor $current, IntegrationListReader $lists): Response
    {
        try {
            $items = self::itemsFor($request, $current, $lists);
        } catch (IntegrationAccountRefused $refusal) {
            return Response::error($refusal->getMessage());
        }

        return Response::json([
            'external' => true,
            'limit' => IntegrationClient::ITEM_LIMIT,
            'items' => $items,
        ]);
    }

    /**
     * The items of the list the arguments name.
     *
     * @param  Request  $request
     * @param  CurrentActor  $current
     * @param  IntegrationListReader  $lists
     * @return list<IntegrationItem>
     *
     * @throws IntegrationAccountRefused also for an argument the tool does not take or that is not written as it should be
     */
    private static function itemsFor(Request $request, CurrentActor $current, IntegrationListReader $lists): array
    {
        $operation = $request->string('operation')->toString();
        $typed = trim($request->string('words')->toString());
        $hasSurplus = array_diff(array_keys($request->all()), self::ARGUMENTS) !== [];
        $isRefused = $hasSurplus || mb_strlen($typed) > self::WORDS_CHARACTER_LIMIT;

        if ($isRefused || preg_match(self::OPERATION, $operation, $keys) !== 1) {
            throw IntegrationAccountRefused::unavailable();
        }

        return $lists->read($current->actor(), $keys[1], $keys[2], Option::fromValue($typed));
    }

    /**
     * The read by its service.list name, and the words an item must hold.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $operations = array_merge(...array_map(self::operationsOf(...), $this->services->all()));

        $operation = $schema->string()
            ->description(__('integrations.mcp.tools.read.operation.description'))
            ->required();

        if ($operations !== []) {
            $operation = $operation->enum($operations);
        }

        return [
            'operation' => $operation,
            'words' => $schema->string()->description(__('integrations.mcp.tools.read.words.description')),
        ];
    }

    /**
     * The reads the service declares, by their service.list names.
     *
     * @param  IntegrationManifestData  $service
     * @return list<string>
     */
    private static function operationsOf(IntegrationManifestData $service): array
    {
        return $service->operations();
    }
}
