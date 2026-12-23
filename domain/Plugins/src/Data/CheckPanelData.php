<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Domain\Plugins\Enums\PluginPanelType;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * One result panel of a check run, of a kind the journal draws itself: its title, its lines as plain text, and what it
 * says while it has none. Nothing in it is markup.
 */
final class CheckPanelData extends JournalData
{
    /**
     * @param  PluginPanelType  $type
     * @param  string  $title
     * @param  list<CheckPanelRowData>  $rows
     * @param  string  $emptyText
     */
    public function __construct(
        public readonly PluginPanelType $type,
        public readonly string $title,
        #[DataCollectionOf(CheckPanelRowData::class)]
        public readonly array $rows,
        public readonly string $emptyText,
    ) {}
}
