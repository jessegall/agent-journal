<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Extensions\Data\ExtensionMenuRowData;
use App\Http\AppContext\NavigationReader;
use App\Http\Data\ExtensionMenuPreviewData;
use Illuminate\Routing\Router;

/**
 * Reads the side menu as it will be, with the rows of an extension where their part and place put them.
 */
final readonly class ExtensionMenuReader
{
    public function __construct(
        private NavigationReader $navigation,
        private Router $router,
    ) {}

    /**
     * The menu with the new rows, each block of new or standing rows marked where it starts.
     *
     * @param  list<ExtensionMenuRowData>  $added
     * @return list<ExtensionMenuPreviewData>
     */
    public function previewWith(array $added): array
    {
        $rows = [];

        foreach ($this->navigation->read()->entries as $entry) {
            foreach ($entry->members() as $member) {
                if ($member instanceof NavigationItem && $this->isShown($member)) {
                    $rows[] = [self::placeOf($member->section, $member->position), $member->label, false];
                }
            }
        }

        foreach ($added as $row) {
            $place = self::placeOf($row->section, $row->position);
            $at = array_find_key($rows, static fn (array $standing): bool => $standing[0] > $place);

            array_splice($rows, $at ?? count($rows), 0, [[$place, $row->label, true]]);
        }

        $preview = [];

        foreach ($rows as $number => [, $label, $isNew]) {
            $startsBlock = $number > 0 && $rows[$number - 1][2] !== $isNew;

            $preview[] = ExtensionMenuPreviewData::from([
                'label' => $label,
                'isNew' => $isNew,
                'startsBlock' => $startsBlock,
            ]);
        }

        return $preview;
    }

    /**
     * Whether the page stands in the sidebar among the sections.
     */
    private function isShown(NavigationItem $item): bool
    {
        return $item->isInSidebar && ! $item->isAtBottom && $this->router->has($item->routeName);
    }

    /**
     * Where a row stands, as the journal orders its menu.
     *
     * @param  NavigationSection  $section
     * @param  int  $position
     * @return array{int, int}
     */
    private static function placeOf(NavigationSection $section, int $position): array
    {
        return [$section->order(), $position];
    }
}
