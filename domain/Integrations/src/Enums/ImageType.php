<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Options\Option;

/**
 * The images a service may have as its icon. A drawing in SVG is none of them, as it can hold a script.
 */
enum ImageType: string
{
    case Png = 'image/png';
    case Ico = 'image/x-icon';
    case Jpeg = 'image/jpeg';
    case Gif = 'image/gif';
    case Webp = 'image/webp';

    /**
     * The type of the image by its first bytes, whatever its service calls it; none for anything else.
     *
     * @param  string  $content
     * @return Option<self>
     */
    public static function ofContent(string $content): Option
    {
        return Option::fromValue(array_find(self::cases(), static fn (self $type): bool => $type->starts($content)));
    }

    /**
     * Whether the content starts as an image of this type does.
     */
    private function starts(string $content): bool
    {
        return match ($this) {
            self::Png => str_starts_with($content, "\x89PNG\r\n\x1a\n"),
            self::Ico => str_starts_with($content, "\x00\x00\x01\x00"),
            self::Jpeg => str_starts_with($content, "\xff\xd8\xff"),
            self::Gif => str_starts_with($content, 'GIF8'),
            self::Webp => str_starts_with($content, 'RIFF') && substr($content, 8, 4) === 'WEBP',
        };
    }
}
