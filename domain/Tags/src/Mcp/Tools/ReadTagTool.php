<?php

declare(strict_types=1);

namespace Domain\Tags\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\Option;
use App\Mcp\Attributes\UseWords;
use App\Mcp\JournalTool;
use Domain\Tags\Support\TagOverviewReader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * What one tag gathers: how many records of each sort have it, and the newest of them.
 */
#[Name('tags_read')]
#[UseWords('tags.mcp.tools.read.done')]
#[Description('tags.mcp.tools.read.description')]
final class ReadTagTool extends JournalTool
{
    /**
     * Gives what the agent finds with the tag, or the tags that look like a word that is none.
     */
    public function handle(Request $request, CurrentActor $current, TagOverviewReader $overviews): Response
    {
        $name = $request->string('tag')->toString();
        $type = Option::fromValue($request->string('type')->toString());
        $page = max(1, $request->integer('page', 1));

        try {
            return Response::json($overviews->overviewOf($name, $page, $current->actor(), $type));
        } catch (DomainRefusal $refusal) {
            return Response::error($refusal->messageForAgent());
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'tag' => $schema->string()->description(__('tags.mcp.tools.read.tag.description'))->required(),
            'type' => $schema->string()->description(__('tags.mcp.tools.read.type.description')),
            'page' => $schema->integer()->description(__('tags.mcp.tools.read.page.description')),
        ];
    }
}
