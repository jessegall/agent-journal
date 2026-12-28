<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * What the prepared checkout starts from: its commit and its branch, each when it has one, and whether newer commits may
 * be missing, and whether it has Git settings of its own.
 */
final class PreparedCheckoutData extends JournalData
{
    /**
     * @param  Option<string>  $commit  none for a folder without a commit yet
     * @param  Option<string>  $branch  none for a checkout that is on no branch
     * @param  bool  $isRemoteUnread  whether the remote could not be read, so it starts from the commits that were here
     * @param  bool  $hasGitSettings  false for a folder without a repository
     * @param  Option<string>  $settingsId  the name of its Git settings when it shares those with other checkouts
     */
    public function __construct(
        #[Regex('/^([0-9a-f]{40}|[0-9a-f]{64})$/')]
        public readonly Option $commit,
        #[Max(250)]
        public readonly Option $branch,
        public readonly bool $isRemoteUnread = false,
        public readonly bool $hasGitSettings = false,
        public readonly Option $settingsId = new None(),
    ) {}
}
