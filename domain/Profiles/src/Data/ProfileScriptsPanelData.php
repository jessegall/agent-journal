<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ListPageItemData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Scripts panel of a profile: the scripts that belong to it, each a way to its editor, and for its creator the form
 * that makes one.
 */
#[TypeScript]
final class ProfileScriptsPanelData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $emptyLine
     * @param  list<ListPageItemData>  $scripts
     * @param  bool  $canCreate  whether the viewer made the profile, and so may make its scripts
     * @param  string  $createHref
     * @param  string  $binding  the profile, written type:id, which a script made here belongs to
     * @param  string  $nameLabel
     * @param  string  $sourceLabel
     * @param  string  $createLabel
     */
    public function __construct(
        public readonly string $title,
        public readonly string $emptyLine,
        #[DataCollectionOf(ListPageItemData::class)]
        public readonly array $scripts,
        public readonly bool $canCreate,
        public readonly string $createHref,
        public readonly string $binding,
        public readonly string $nameLabel,
        public readonly string $sourceLabel,
        public readonly string $createLabel,
    ) {}
}
