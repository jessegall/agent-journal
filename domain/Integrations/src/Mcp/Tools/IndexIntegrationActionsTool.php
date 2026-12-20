<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Mcp\JournalTool;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Profiles\ProfilesDomain;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('integration_actions_index')]
#[RequiresOptionalDomain(ProfilesDomain::class)]
#[Description('integrations.mcp.tools.index_actions.description')]
final class IndexIntegrationActionsTool extends JournalTool
{
    /**
     * The most actions one answer holds.
     */
    private const int SHOWN_LIMIT = 10;

    /**
     * The actions the agent may use that hold the words, a few at a time.
     */
    public function handle(Request $request, CurrentActor $current, OfferedActionReader $offers): Response
    {
        $words = Option::fromValue($request->string('words')->trim()->toString());
        $from = max(0, $request->integer('from'));

        $actorId = $current->actor()->actorId();
        $offered = $offers->all($actorId);
        $found = array_filter($offered, static fn (OfferedAction $offer): bool => $offer->matches($words));
        $shown = array_slice(array_values($found), $from, self::SHOWN_LIMIT);

        return Response::json([
            'external' => true,
            'found' => count($found),
            'actions' => array_map(static fn (OfferedAction $offer): array => $offer->facts(), $shown),
        ]);
    }

    /**
     * The words searched for, and how many found actions to leave out from the start.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'words' => $schema->string()->description(__('integrations.mcp.tools.index_actions.words.description')),
            'from' => $schema->integer()->description(__('integrations.mcp.tools.index_actions.from.description')),
        ];
    }
}
