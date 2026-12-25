<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Http\Support\SafeMarkdown;
use Domain\Plugins\Data\DashboardBarsBlockData;
use Domain\Plugins\Data\DashboardBlockData;
use Domain\Plugins\Data\DashboardCardBlockData;
use Domain\Plugins\Data\DashboardCodeBlockData;
use Domain\Plugins\Data\DashboardFactsBlockData;
use Domain\Plugins\Data\DashboardFileBlockData;
use Domain\Plugins\Data\DashboardHeadingBlockData;
use Domain\Plugins\Data\DashboardListBlockData;
use Domain\Plugins\Data\DashboardNumberBlockData;
use Domain\Plugins\Data\DashboardProgressBlockData;
use Domain\Plugins\Data\DashboardSideBySideBlockData;
use Domain\Plugins\Data\DashboardTableBlockData;
use Domain\Plugins\Data\DashboardTextBlockData;
use Domain\Plugins\Data\DashboardUnsupportedBlockData;
use Domain\Plugins\Enums\DashboardBlockType;
use Illuminate\Support\Arr;

/**
 * Turns the stored blocks of a page into what the page draws. They were checked when the dashboard was made.
 */
final readonly class DashboardBlockBuilder
{
    /**
     * The blocks in their order, each as the data of its type.
     *
     * @param  list<array<string, mixed>>  $stored
     * @return list<DashboardBlockData>
     */
    public static function build(array $stored): array
    {
        return array_map(self::blockOf(...), $stored);
    }

    /**
     * One block, with the blocks inside it.
     *
     * @param  array<string, mixed>  $stored
     * @return DashboardBlockData
     */
    private static function blockOf(array $stored): DashboardBlockData
    {
        $type = DashboardBlockType::from($stored['type']);
        $values = Arr::except($stored, 'type');

        return match ($type) {
            DashboardBlockType::SideBySide => DashboardSideBySideBlockData::from(self::withInner($values)),
            DashboardBlockType::Card => DashboardCardBlockData::from(self::withInner($values)),
            DashboardBlockType::Heading => DashboardHeadingBlockData::from($values),
            DashboardBlockType::Text => new DashboardTextBlockData(SafeMarkdown::htmlOf($values['text'])),
            DashboardBlockType::Number => DashboardNumberBlockData::from($values),
            DashboardBlockType::Bars => DashboardBarsBlockData::from($values),
            DashboardBlockType::Progress => DashboardProgressBlockData::from($values),
            DashboardBlockType::Table => self::tableOf($values),
            DashboardBlockType::List => DashboardListBlockData::from($values),
            DashboardBlockType::Facts => DashboardFactsBlockData::from($values),
            DashboardBlockType::Code => DashboardCodeBlockData::from($values),
            DashboardBlockType::File => DashboardFileBlockData::from($values),
            DashboardBlockType::Unsupported => new DashboardUnsupportedBlockData(),
        };
    }

    /**
     * The values of a block that holds others, with those as data.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function withInner(array $values): array
    {
        return [
            ...$values,
            'blocks' => self::build($values['blocks']),
        ];
    }

    /**
     * A table, whose entries stay as the plugin gave them: a value for each column.
     *
     * @param  array<string, mixed>  $values
     * @return DashboardTableBlockData
     */
    private static function tableOf(array $values): DashboardTableBlockData
    {
        return DashboardTableBlockData::from([
            ...Arr::except($values, ['rows', 'sortable']),
            'entries' => $values['rows'],
            'isSortable' => $values['sortable'] ?? true,
        ]);
    }
}
