<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use App\Http\Data\BadgeData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderStateData;
use Closure;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One row of a section of a project's page, such as an agent, a chat or a backup: what it is, a line under it, its state,
 * a value at its end and what can be done with it. A row about a record leads to it.
 */
#[TypeScript]
final class ProjectRowData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $text
     * @param  string|Optional  $line
     * @param  string|Optional  $note
     * @param  ReaderStateData|Optional  $state
     * @param  BadgeData|Optional  $badge
     * @param  string|Optional  $href
     * @param  Icon|Optional  $icon
     * @param  list<PageActionData>  $actions
     */
    public function __construct(
        public readonly string $key,
        public readonly string $text,
        public readonly string|Optional $line = new Optional(),
        public readonly string|Optional $note = new Optional(),
        public readonly ReaderStateData|Optional $state = new Optional(),
        public readonly BadgeData|Optional $badge = new Optional(),
        public readonly string|Optional $href = new Optional(),
        public readonly Icon|Optional $icon = new Optional(),
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions = [],
    ) {}

    /**
     * The row with only the actions that are offered.
     *
     * @param  Closure(PageActionData): bool  $isOffered
     * @return self
     */
    public function offering(Closure $isOffered): self
    {
        return clone ($this, ['actions' => array_values(array_filter($this->actions, $isOffered))]);
    }

    /**
     * The items, each with only the actions that are offered.
     *
     * @param  list<self>  $items
     * @param  Closure(PageActionData): bool  $isOffered
     * @return list<self>
     */
    public static function offeredOf(array $items, Closure $isOffered): array
    {
        return array_map(static fn (self $item): self => $item->offering($isOffered), $items);
    }
}
