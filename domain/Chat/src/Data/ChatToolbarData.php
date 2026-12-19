<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\ProjectLocationData;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Screens\Data\ChildScreenTabData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The bar under the chat tabs for the open chat: its panels, the project its agent works in, and the chat's menu.
 */
#[TypeScript]
final class ChatToolbarData extends JournalData implements Contextual
{
    /**
     * @param  string  $label
     * @param  list<ChildScreenTabData>  $panels
     * @param  Option<ProjectLocationData>  $location  the project the chat's agent works in; none while it works in none
     * @param  Option<MenuReferenceData>  $contextMenu  the chat's own menu, such as Rename and Delete
     * @param  string  $menuSubject
     */
    public function __construct(
        public readonly string $label,
        #[DataCollectionOf(ChildScreenTabData::class)]
        public readonly array $panels,
        #[WithCastAndTransformer(OptionCast::class, ProjectLocationData::class)]
        public readonly Option $location,
        public readonly Option $contextMenu,
        public readonly string $menuSubject,
    ) {}
}
