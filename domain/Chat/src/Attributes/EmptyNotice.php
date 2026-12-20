<?php

declare(strict_types=1);

namespace Domain\Chat\Attributes;

use App\Engine\Reflection\Reflector;
use App\Http\Data\PageNoticeData;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\SharedTab;
use Attribute;

/**
 * What a panel beside a chat shows while it holds nothing: the translation keys of its title and of the line under it.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class EmptyNotice
{
    public function __construct(private string $titleKey, private string $textKey) {}

    /**
     * The notice of the page, or of the sibling whose tab it opens under, with the icon of that tab.
     *
     * @param  class-string  $page
     * @return PageNoticeData
     */
    public static function of(string $page): PageNoticeData
    {
        $reflector = Reflector::of($page);

        $tab = $reflector->findAttribute(SharedTab::class)
            ->map(static fn (SharedTab $shared): string => $shared->sibling)
            ->getOrElse($page);

        $notice = Reflector::of($tab)->attribute(self::class);

        return PageNoticeData::of(ChildScreen::of($tab)->icon, __($notice->titleKey), __($notice->textKey));
    }
}
