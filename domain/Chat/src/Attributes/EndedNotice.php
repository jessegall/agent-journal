<?php

declare(strict_types=1);

namespace Domain\Chat\Attributes;

use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Http\Data\PageNoticeData;
use App\Http\Screens\Attributes\ChildScreen;
use Attribute;

/**
 * What a panel beside a chat shows above its records while every one of them has ended: the translation keys of its title
 * and of the line under it.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class EndedNotice
{
    public function __construct(private string $titleKey, private string $textKey) {}

    /**
     * The notice of the page, with the icon of its tab; none for a page that names none.
     *
     * @param  class-string  $page
     * @return Option<PageNoticeData>
     */
    public static function find(string $page): Option
    {
        $icon = ChildScreen::of($page)->icon;

        return Reflector::of($page)->findAttribute(self::class)->map(
            static fn (self $notice): PageNoticeData => PageNoticeData::of(
                $icon,
                __($notice->titleKey),
                __($notice->textKey),
            ),
        );
    }
}
