<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Attributes\SensitiveTool;
use App\Engine\Options\Option;
use App\Mcp\JournalTool;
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
        $operation = $request->string('operation')->toString();
        $typed = trim($request->string('words')->toString());

        if (mb_strlen($typed) > self::WORDS_CHARACTER_LIMIT) {
            return $this->argumentRefusal();
        }

        if (preg_match(self::OPERATION, $operation, $keys) !== 1) {
            return $this->argumentRefusal();
        }

        foreach ($this->services->find($keys[1]) as $service) {
            if (! in_array($operation, $service->operations(), true)) {
                return $this->argumentRefusal();
            }
        }

        try {
            $items = $lists->read($current->actor(), $keys[1], $keys[2], Option::fromValue($typed));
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
     * The refusal for an operation or words argument the tool does not accept.
     */
    private function argumentRefusal(): Response
    {
        $operations = implode(', ', $this->services->github()->operations());

        return Response::error(__('integrations.prompts.read.argument', [
            'operations' => $operations,
            'limit' => self::WORDS_CHARACTER_LIMIT,
        ]));
    }

    /**
     * The read by its service.list name, and the words an item must hold.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'operation' => $schema->string()
                ->enum($this->services->github()->operations())
                ->description(__('integrations.mcp.tools.read.operation.description'))
                ->required(),
            'words' => $schema->string()->description(__('integrations.mcp.tools.read.words.description')),
        ];
    }
}
