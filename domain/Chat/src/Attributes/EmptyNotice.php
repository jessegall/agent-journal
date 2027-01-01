<?php

declare(strict_types=1);

namespace Domain\Chat\Attributes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Enums\Icon;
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
    /**
     * @param  string  $titleKey
     * @param  Option<string>  $textKey
     */
    public function __construct(private string $titleKey, private Option $textKey = new None()) {}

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

        return $notice->noticeWith(ChildScreen::of($tab)->icon);
    }

    /**
     * The notice with the icon, with its line when it has one.
     */
    private function noticeWith(Icon $icon): PageNoticeData
    {
        return $this->textKey
            ->map(fn (string $key): PageNoticeData => PageNoticeData::of($icon, __($this->titleKey), __($key)))
            ->getOrCall(fn (): PageNoticeData => PageNoticeData::titled($icon, __($this->titleKey)));
    }
}
