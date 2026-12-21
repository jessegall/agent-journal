<?php

declare(strict_types=1);

namespace Domain\Memory\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Mcp\Tools\CreateMemoryTool;
use Domain\Memory\Mcp\Tools\DeleteMemoryTool;
use Domain\Memory\Mcp\Tools\UpdateMemoryTool;
use Domain\Memory\Mcp\Tools\WeighMemoriesTool;
use Domain\Memory\Models\Memory;
use Illuminate\Support\Str;

/**
 * Marks a saved, edited, weighed or deleted memory in the chat of the run that did it: the memory's number or how many were
 * weighed for anyone in the chat, and a memory's text for its own agent only.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MarkMemory implements Job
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
     * The deleted.
     */
    public const string DELETED = 'memory.deleted';

    /**
     * The key of the action each memory tool marks.
     */
    private const array KEYS = [
        CreateMemoryTool::class => self::SAVED,
        UpdateMemoryTool::class => self::EDITED,
        WeighMemoriesTool::class => self::WEIGHED,
        DeleteMemoryTool::class => self::DELETED,
    ];

    /**
     * @param  Option<RunOrigin>  $origin  the run behind the request; none outside a run
     * @param  class-string  $tool
     * @param  list<string>  $memoryIds
     * @param  Option<int>  $deletedNumber  the number of a memory that is deleted, as nothing else keeps it
     */
    public function __construct(
        public string $tool,
        public array $memoryIds,
        public Option $origin = new None(),
        public Option $deletedNumber = new None(),
    ) {}

    /**
     * Writes the mark in the chat of the run; a saved or edited memory of another actor gets none.
     */
    public function handle(ChatApi $chat): void
    {
        foreach ($this->origin as $origin) {
            if (self::KEYS[$this->tool] === self::WEIGHED) {
                $this->mark($chat, $origin, $this->weighedPreview());

                continue;
            }

            foreach ($this->deletedNumber as $number) {
                $this->mark($chat, $origin, __('memory.mark.number', ['number' => $number]));
            }

            foreach ($this->memoryOf($origin) as $memory) {
                $isPermanent = $memory->status->is(MemoryStatus::Permanent);

                $preview = __($isPermanent ? 'memory.mark.permanent_number' : 'memory.mark.number', [
                    'number' => $memory->number,
                ]);

                $this->mark($chat, $origin, $preview, [
                    'number' => $memory->number,
                    'text' => $memory->text,
                ], new Some(RecordReference::of($memory)));
            }
        }
    }

    /**
     * Writes the mark of the tool's action once, in the chat of the run.
     *
     * @param  ChatApi  $chat
     * @param  RunOrigin  $origin
     * @param  string  $preview
     * @param  array<string, mixed>  $payload
     * @param  Option<RecordReference>  $memory  the memory the mark opens; none for a mark of several or a deleted one
     * @return void
     */
    private function mark(
        ChatApi $chat,
        RunOrigin $origin,
        string $preview,
        array $payload = [],
        Option $memory = new None(),
    ): void {
        $chat->mark(
            $origin,
            self::class,
            $this->tool,
            (string) Str::ulid(),
            self::KEYS[$this->tool],
            $preview,
            $payload,
            $memory,
        );
    }

    /**
     * How many memories were weighed, for anyone in the chat.
     */
    private function weighedPreview(): string
    {
        $count = count(array_unique($this->memoryIds));

        return trans_choice('memory.mark.count', $count, ['count' => $count]);
    }

    /**
     * The memory the run's own agent saved or edited; none for a memory of another actor or one that is gone.
     *
     * @param  RunOrigin  $origin
     * @return Option<Memory>
     */
    private function memoryOf(RunOrigin $origin): Option
    {
        return Memory::query()->whereKey($this->memoryIds)->option()
            ->filter(static fn (Memory $memory): bool => $memory->actor_id === $origin->actorId);
    }
}
