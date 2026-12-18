<?php

declare(strict_types=1);

namespace Domain\Memory\Jobs;

use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Http\Pages\Enums\MarkStep;
use Domain\Chat\ChatApi;
use Domain\Chat\ChatDomain;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Memory\Mcp\Tools\CreateMemoryTool;
use Domain\Memory\Mcp\Tools\UpdateMemoryTool;
use Domain\Memory\Mcp\Tools\WeighMemoriesTool;
use Domain\Memory\Models\Memory;
use Illuminate\Support\Str;

/**
 * Marks a saved, edited or weighed memory in the chat of the run that did it: the memory's number or how many were
 * weighed for anyone in the chat, and a memory's text for its own agent only.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MarkMemory implements DisplayOnly, Job
{
    /**
     * The keys of the memory actions a chat marks.
     */
    public const string SAVED = 'memory.saved';

    /**
     * The edited.
     */
    public const string EDITED = 'memory.edited';

    /**
     * The weighed.
     */
    public const string WEIGHED = 'memory.weighed';

    /**
     * The key of the action each memory tool marks.
     */
    private const array KEYS = [
        CreateMemoryTool::class => self::SAVED,
        UpdateMemoryTool::class => self::EDITED,
        WeighMemoriesTool::class => self::WEIGHED,
    ];

    /**
     * @param  Option<RunOrigin>  $origin  the run behind the request; none outside a run
     * @param  class-string  $tool
     * @param  list<string>  $memoryIds
     */
    public function __construct(public string $tool, public array $memoryIds, public Option $origin = new None()) {}

    /**
     * Writes the mark in the chat of the run; a saved or edited memory of another actor gets none.
     */
    public function handle(ChatApi $chat): void
    {
        foreach ($this->origin as $origin) {
            $key = self::KEYS[$this->tool];
            $id = (string) Str::ulid();
            $source = new MarkSource($origin, self::class, $this->tool, MarkStep::Completed, $id);

            foreach ($this->contentFor($origin, $key) as $content) {
                $chat->mark($source, $key, $content);
            }
        }
    }

    /**
     * What the mark shows: how many memories were weighed, or the number of the agent's memory with its text; none for
     * a memory of another actor or one that is gone.
     *
     * @param  RunOrigin  $origin
     * @param  string  $key
     * @return Option<MarkContent>
     */
    private function contentFor(RunOrigin $origin, string $key): Option
    {
        $isWeighing = $key === self::WEIGHED;

        if ($isWeighing) {
            $count = count(array_unique($this->memoryIds));
            $preview = trans_choice('memory.mark.count', $count, ['count' => $count]);

            return new Some(new MarkContent([], new Some($preview)));
        }

        return Memory::query()->whereKey($this->memoryIds)->option()
            ->filter(static fn (Memory $memory): bool => $memory->actor_id === $origin->actorId)
            ->map(self::contentOf(...));
    }

    /**
     * The memory's number for anyone in the chat, and its number and text for its dialog.
     */
    private static function contentOf(Memory $memory): MarkContent
    {
        $preview = __('memory.mark.number', ['number' => $memory->number]);

        return new MarkContent([
            'number' => $memory->number,
            'text' => $memory->text,
        ], new Some($preview));
    }
}
