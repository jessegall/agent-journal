<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Http\Data\ProjectPlaceData;
use App\Http\Screens\Data\ChildScreenTabData;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The bar under the chat tabs for the open chat: its panels, the project its agent works in, and the chat's menu.
 */
#[TypeScript]
final class ChatToolbarData extends JournalData
{
    /**
     * @param  string  $label
     * @param  list<ChildScreenTabData>  $panels
     * @param  Option<ProjectPlaceData>  $place  the project the chat's agent works in; none while it works in none
     * @param  Option<string>  $contextMenu  the mark of the chat's own menu, such as Rename and Delete
     * @param  string  $menuSubject
     */
    public function __construct(
        public readonly string $label,
        #[DataCollectionOf(ChildScreenTabData::class)]
        public readonly array $panels,
        #[WithCastAndTransformer(OptionCast::class, ProjectPlaceData::class)]
        public readonly Option $place,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $contextMenu,
        public readonly string $menuSubject,
    ) {}
}
