<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Records\Pages\Data\RecordCard;
use Illuminate\Contracts\Routing\UrlGenerator;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The props of a record's links part: the record they leave from and the linked records the user may see.
 *
 * @deprecated
 */
#[TypeScript]
final class RecordLinksSectionData extends Data
{
    #[Computed]
    public string $linkUrl {
        get => $this->urls->route('links.add', absolute: false);
    }

    #[Computed]
    public string $unlinkUrl {
        get => $this->urls->route('links.remove', absolute: false);
    }

    /**
     * @param  list<RecordCard>  $links
     */
    public function __construct(
        public readonly string $source,
        #[DataCollectionOf(RecordCard::class)]
        public readonly array $links,
        #[Hidden, FromContainer(UrlGenerator::class)]
        public readonly UrlGenerator $urls,
    ) {}
}
