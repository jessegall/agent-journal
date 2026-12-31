<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The facts on the second line of an item of a list, each in its own place: its priority, who has it, its badges and then
 * a few words.
 */
#[TypeScript]
final class ListFactsData extends JournalData
{
    /**
     * @param  PanelItemSettingData  $priority
     * @param  Option<string>  $assignee  the name of who has it; none while nobody has it
     * @param  string  $assigneeLabel  what its circle says when pointed at
     * @param  list<ListBadgeData>  $badges
     * @param  Option<string>  $words  what else the line says, after the badges
     */
    public function __construct(
        public readonly PanelItemSettingData $priority,
        public readonly Option $assignee,
        public readonly string $assigneeLabel,
        #[DataCollectionOf(ListBadgeData::class)]
        public readonly array $badges = [],
        public readonly Option $words = new None(),
    ) {}

    /**
     * The facts with these badges.
     *
     * @param  list<ListBadgeData>  $badges
     * @return self
     */
    public function withBadges(array $badges): self
    {
        return clone ($this, ['badges' => $badges]);
    }
}
