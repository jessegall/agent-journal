<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

use App\Engine\Actors\Contracts\Actor;
use Closure;
use Domain\Core\Agents\AgentActorType;
use Domain\Toolkits\Dto\AgentLimit;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Models\ToolkitImage;

/**
 * Reads what an agent is kept to when it changes something agents start on.
 */
final readonly class AgentLimitReader
{
    public function __construct(private AgentActorType $agents, private ToolkitChoiceReader $choices) {}

    /**
     * The limit of the actor on the image of the id.
     *
     * @param  Actor  $actor
     * @param  string  $imageId
     * @param  list<string>  $toolkits  the toolkits named for after the change
     * @return AgentLimit
     */
    public function onImage(Actor $actor, string $imageId, array $toolkits): AgentLimit
    {
        if (! $this->agents->includes($actor) || ! $this->isInUse($imageId)) {
            return new AgentLimit();
        }

        // An image takes the newest version of a toolkit named by its key alone.
        return $this->limitFor($toolkits, static fn (ToolkitEntry $entry): string => $entry->key);
    }

    /**
     * The limit of the actor on the toolkit of the key, which counts while an image in use holds it.
     *
     * @param  Actor  $actor
     * @param  string  $key
     * @param  list<string>  $contents  what is named for the toolkit after the change
     * @return AgentLimit
     */
    public function onToolkit(Actor $actor, string $key, array $contents): AgentLimit
    {
        if (! $this->agents->includes($actor)) {
            return new AgentLimit();
        }

        $holding = ToolkitImage::query()->usingKey($key)->textsOf('id');

        if (! array_any($holding, $this->isInUse(...))) {
            return new AgentLimit();
        }

        // A toolkit keeps the version of all it holds, so only the newest one of a built-in may be added.
        return $this->limitFor($contents, static fn (ToolkitEntry $entry): string => $entry->reference()->pin());
    }

    /**
     * Whether agents or records start on the image.
     */
    private function isInUse(string $imageId): bool
    {
        return ToolkitImage::query()->whereKey($imageId)->whereHas('choices')->exists()
            || $this->choices->usersOfImage($imageId) !== [];
    }

    /**
     * The limit that lets the built-in ones among these be added.
     *
     * @param  list<string>  $toolkits
     * @param  Closure(ToolkitEntry): string  $nameOf  how a built-in has to be named
     * @return AgentLimit
     */
    private function limitFor(array $toolkits, Closure $nameOf): AgentLimit
    {
        $addable = ToolkitEntry::query()
            ->withKeys(AgentLimit::keysOf($toolkits))
            ->get()
            ->filter(static fn (ToolkitEntry $entry): bool => $entry->origin->is(EntryOrigin::Shipped))
            ->map($nameOf)
            ->values()
            ->all();

        return new AgentLimit(true, $addable);
    }
}
