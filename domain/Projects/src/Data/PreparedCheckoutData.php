<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * What the prepared checkout starts from: its commit, and its branch when it is on one.
 */
final class PreparedCheckoutData extends JournalData
{
    /**
     * @param  string  $commit
     * @param  Option<string>  $branch  none for a checkout that is on no branch
     */
    public function __construct(
        #[Regex('/^([0-9a-f]{40}|[0-9a-f]{64})$/')]
        public readonly string $commit,
        #[Max(250)]
        public readonly Option $branch = new None(),
    ) {}
}
