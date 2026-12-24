<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Data\ListPageItemData;
use Domain\Profiles\ProfilesDomain;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Scripts panel of a profile: the scripts that belong to it, each a way to its editor, and for its creator the form
 * that makes one.
 */
#[TypeScript]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final class ProfileScriptsPanelData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $emptyLine
     * @param  list<ListPageItemData>  $items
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
        public readonly array $items,
        public readonly string $createHref,
        public readonly string $binding,
        public readonly string $nameLabel,
        public readonly string $sourceLabel,
        public readonly string $createLabel,
    ) {}
}
