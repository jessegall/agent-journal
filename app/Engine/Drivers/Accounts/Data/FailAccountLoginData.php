<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * Why a login ended without an account.
 */
final class FailAccountLoginData extends JournalData
{
    /**
     * @param  Option<string>  $failure
     */
    public function __construct(
        #[Min(1)]
        public readonly Option $failure = new None(),
    ) {}
}
