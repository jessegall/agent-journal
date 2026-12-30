<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Http\Support\SafeMarkdown;
use Domain\Plugins\Dashboards\DashboardButton;
use Domain\Plugins\Data\DashboardBarsBlockData;
use Domain\Plugins\Data\DashboardBlockData;
use Domain\Plugins\Data\DashboardCardBlockData;
use Domain\Plugins\Data\DashboardCodeBlockData;
use Domain\Plugins\Data\DashboardFactsBlockData;
use Domain\Plugins\Data\DashboardFileBlockData;
use Domain\Plugins\Data\DashboardHeadingBlockData;
use Domain\Plugins\Data\DashboardHistoryData;
use Domain\Plugins\Data\DashboardListBlockData;
use Domain\Plugins\Data\DashboardNumberBlockData;
use Domain\Plugins\Data\DashboardProgressBlockData;
use Domain\Plugins\Data\DashboardSideBySideBlockData;
use Domain\Plugins\Data\DashboardTableBlockData;
use Domain\Plugins\Data\DashboardTextBlockData;
use Domain\Plugins\Data\DashboardTrendBlockData;
use Domain\Plugins\Data\DashboardUnsupportedBlockData;
use Domain\Plugins\Enums\DashboardBlockType;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Support\Arr;

/**
 * Turns the stored blocks of a page into what the page draws. They were checked when the dashboard was made.
 */
final readonly class DashboardBlockBuilder
{
    public function __construct(private DashboardButtonReader $buttons) {}

    /**
     * The blocks in their order, each as the data of its type. Who may not press a button does not get it.
     *
     * @param  list<array<string, mixed>>  $stored
     * @param  ProjectPlugin  $choice
     * @return list<DashboardBlockData>
     */
    public function build(array $stored, ProjectPlugin $choice): array
    {
        $shown = array_filter($stored, $this->isShown(...));

        return array_map($this->blockOf(?, $choice), array_values($shown));
    }

    /**
     * Whether the viewer gets the block.
     *
     * @param  array<string, mixed>  $stored
     * @return bool
     */
    private function isShown(array $stored): bool
    {
        return $stored['type'] !== DashboardBlockType::Button->value || $this->buttons->canPress();
    }

    /**
     * One block, with the blocks inside it.
     *
     * @param  array<string, mixed>  $stored
     * @param  ProjectPlugin  $choice
     * @return DashboardBlockData
     */
    private function blockOf(array $stored, ProjectPlugin $choice): DashboardBlockData
    {
        $type = DashboardBlockType::from($stored['type']);
        $values = Arr::except($stored, 'type');

        return match ($type) {
            DashboardBlockType::SideBySide => DashboardSideBySideBlockData::from($this->withInner($values, $choice)),
            DashboardBlockType::Card => DashboardCardBlockData::from($this->withInner($values, $choice)),
            DashboardBlockType::Heading => DashboardHeadingBlockData::from($values),
            DashboardBlockType::Text => DashboardTextBlockData::from(['html' => SafeMarkdown::htmlOf($values['text'])]),
            DashboardBlockType::Number => DashboardNumberBlockData::from($values),
            DashboardBlockType::Bars => DashboardBarsBlockData::from($values),
            DashboardBlockType::Progress => DashboardProgressBlockData::from($values),
            DashboardBlockType::Table => self::tableOf($values),
            DashboardBlockType::List => DashboardListBlockData::from($values),
            DashboardBlockType::Facts => DashboardFactsBlockData::from($values),
            DashboardBlockType::Code => DashboardCodeBlockData::from($values),
            DashboardBlockType::File => DashboardFileBlockData::from($values),
            DashboardBlockType::Trend => DashboardTrendBlockData::ofBlock($values, self::historyOf($choice)),
            DashboardBlockType::Button => $this->buttons->read(DashboardButton::ofBlock($stored), $choice),
            DashboardBlockType::Unsupported => DashboardUnsupportedBlockData::from(),
        };
    }

    /**
     * The values of a block that holds others, with those as data.
     *
     * @param  array<string, mixed>  $values
     * @param  ProjectPlugin  $choice
     * @return array<string, mixed>
     */
    private function withInner(array $values, ProjectPlugin $choice): array
    {
        return [
            ...$values,
            'blocks' => $this->build($values['blocks'], $choice),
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

    /**
     * The numbers the dashboards of the project kept.
     */
    private static function historyOf(ProjectPlugin $choice): DashboardHistoryData
    {
        return $choice->dashboard->kept_numbers ?? DashboardHistoryData::from();
    }
}
