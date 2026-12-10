<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Data;

use App\Http\Navigation\Layout\Data\LayoutMenuData;
use App\Http\Pages\ChildPages\Data\ChildPageTabData;
use App\Http\Pages\ReaderPage\ReaderPage;
use Domain\Documents\Enums\AttentionStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The header of a document or report page: its number, attention, title and abstract, the tabs it opens at, and for a
 * document its revision and actions. It carries no text.
 *
 * @deprecated
 */
#[TypeScript]
final class RecordHeaderData extends Data
{
    /**
     * @param  list<ChildPageTabData>  $tabs
     */
    public function __construct(
        public readonly string $number,
        public readonly AttentionStatus $attention,
        public readonly ReaderPage $page,
        #[DataCollectionOf(ChildPageTabData::class)]
        public readonly array $tabs,
        public readonly string|Optional $revision = new Optional(),
        public readonly LayoutMenuData|Optional $actions = new Optional(),
    ) {}
}
