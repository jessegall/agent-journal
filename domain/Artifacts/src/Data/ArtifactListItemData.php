<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Menus\Data\MenuReferenceData;
use Carbon\CarbonInterface;
use Domain\Artifacts\Models\Artifact;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An artifact as a row of the list: what it is, its type, who made it, for which project and when it changed.
 */
#[TypeScript]
final class ArtifactListItemData extends ListPageItemData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Option<string>  $line
     * @param  Icon  $icon
     * @param  Option<string>  $href
     * @param  Option<MenuReferenceData>  $contextMenu
     * @param  string  $type
     * @param  string  $maker
     * @param  Option<string>  $project
     * @param  CarbonInterface  $time
     */
    public function __construct(
        string $key,
        string $label,
        Option $line,
        Icon $icon,
        Option $href,
        Option $contextMenu,
        public readonly string $type,
        public readonly string $maker,
        public readonly Option $project,
        public readonly CarbonInterface $time,
    ) {
        parent::__construct(
            key: $key,
            label: $label,
            line: $line,
            icon: $icon,
            href: $href,
            contextMenu: $contextMenu,
        );
    }

    /**
     * An artifact where other records stand beside it: its title, its icon and the address of its page.
     */
    public static function besideRecords(Artifact $artifact): ListPageItemData
    {
        return ListPageItemData::of($artifact->id, $artifact->title, Icon::Layers, $artifact->address());
    }
}
