<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The actions of a page's header: its primary action, the ones beside it and those in its menu.
 */
#[TypeScript]
final class PageActionSetData extends JournalData
{
    /**
     * @param  PageActionData|Optional  $primary
     * @param  list<PageActionData>  $secondary
     * @param  PageMenuData|Optional  $menu
     */
    public function __construct(
        public readonly PageActionData|Optional $primary,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $secondary,
        public readonly PageMenuData|Optional $menu,
    ) {}

    /**
     * A header with no actions.
     */
    public static function none(): self
    {
        return new self(Optional::create(), [], Optional::create());
    }

    /**
     * A primary action alone.
     */
    public static function withPrimary(PageActionData $primary): self
    {
        return self::withOptions($primary, []);
    }

    /**
     * A primary action with the options behind its caret, and no menu.
     *
     * @param  PageActionData  $primary
     * @param  list<PageActionData>  $options
     * @return self
     */
    public static function withOptions(PageActionData $primary, array $options): self
    {
        return new self($primary, $options, Optional::create());
    }
}
