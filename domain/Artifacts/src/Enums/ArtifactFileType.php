<?php

declare(strict_types=1);

namespace Domain\Artifacts\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\Option;
use Illuminate\Support\Str;

/**
 * What a file of an artifact is, as its name says.
 */
enum ArtifactFileType: string
{
    use ComparesSelf;

    case Index = 'index';
    case Style = 'style';
    case Screen = 'screen';
    case Part = 'part';
    case Data = 'data';
    case Font = 'font';

    /**
     * A finished still screen, which the journal writes and no publish can name.
     */
    case Finished = 'finished';

    /**
     * The folder whose files are pictures, which an artifact does not take.
     */
    public const string PICTURES = 'pictures/';

    /**
     * The type of the file of the name; none for a name an artifact does not take.
     *
     * @param  string  $name
     * @return Option<self>
     */
    public static function ofName(string $name): Option
    {
        return Option::fromValue(array_find(self::cases(), static fn (self $type): bool => $type->takes($name)));
    }

    /**
     * Whether a file of the name is of this type.
     */
    private function takes(string $name): bool
    {
        return Str::isMatch($this->pattern(), $name);
    }

    /**
     * What the whole name of a file of this type looks like, which leaves no way out of its folder.
     */
    private function pattern(): string
    {
        return match ($this) {
            self::Index => '/\Aartifact\.json\z/',
            self::Style => '/\Astyle\.css\z/',
            self::Screen => '/\Ascreens\/[A-Za-z0-9][A-Za-z0-9_-]{0,99}\.html\z/',
            self::Part => '/\Aparts\/[A-Za-z0-9][A-Za-z0-9_-]{0,99}\.html\z/',
            self::Data => '/\Adata\/[A-Za-z0-9][A-Za-z0-9._-]{0,99}\z/',
            self::Font => '/\Afonts\/[A-Za-z0-9][A-Za-z0-9_-]{0,99}\.woff2\z/',
            self::Finished => '/(?!)/',
        };
    }
}
