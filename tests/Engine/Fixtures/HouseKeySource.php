<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\SignIns\Contracts\SavedKeySource;
use App\Engine\SignIns\Data\SavedKeyLinkData;
use Override;

/**
 * Keeps the key of a house for its owner.
 */
final readonly class HouseKeySource implements SavedKeySource
{
    public const string TOKEN = 'house';

    public const string OWNER = 'owner';

    #[Override]
    public function picker(): PageComponentData
    {
        return new PageComponentData(new None(), 'components/HousePicker');
    }

    #[Override]
    public function linkTo(string $token, string $ownerId): Option
    {
        $link = new SavedKeyLinkData('House', '/house');

        return Option::when(self::isHouseOf($token, $ownerId), $link);
    }

    #[Override]
    public function valueOf(string $token, string $ownerId): Option
    {
        return Option::when(self::isHouseOf($token, $ownerId), 'key-of-the-house');
    }

    /**
     * Whether the token stands for the house of its owner.
     */
    private static function isHouseOf(string $token, string $ownerId): bool
    {
        return [$token, $ownerId] === [self::TOKEN, self::OWNER];
    }
}
