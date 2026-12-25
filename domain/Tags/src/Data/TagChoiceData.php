<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Data\JournalData;
use Domain\Tags\Models\Tag;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A tag that can be put on a record, with how many records the viewer finds with it.
 */
#[TypeScript]
final class TagChoiceData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly int $count,
    ) {}

    /**
     * The tag with the count its query gave.
     */
    public static function fromTag(Tag $tag): self
    {
        return new self($tag->id, $tag->name, (int) $tag->tagged_records_count);
    }
}
