<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Tags\Dto\TaggableType;
use Domain\Tags\Dto\TagUse;
use Domain\Tags\Models\Tag;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A tag as an item of its list: what it holds of each sort, and how many records in all.
 */
#[TypeScript]
final class TagListItemData extends ListPageItemData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Option<string>  $line
     * @param  Option<string>  $href
     * @param  int  $count
     */
    public function __construct(
        string $key,
        string $label,
        Option $line,
        Option $href,
        public readonly int $count,
    ) {
        parent::__construct(key: $key, label: $label, line: $line, icon: Icon::Tag, href: $href);
    }

    /**
     * The tag with what the viewer finds with it.
     *
     * @param  Tag  $tag
     * @param  TagUse  $use
     * @param  list<TaggableType>  $types
     * @return self
     */
    public static function ofUse(Tag $tag, TagUse $use, array $types): self
    {
        $words = [];

        foreach ($types as $type) {
            if ($use->countOf($type) > 0) {
                $words[] = $type->countWords($use->countOf($type));
            }
        }

        return self::from([
            'key' => $tag->id,
            'label' => $tag->name,
            'line' => implode(' · ', $words),
            'href' => route('tags.show', $tag->id),
            'count' => $use->total(),
        ]);
    }
}
