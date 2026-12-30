<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Dto;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a sign-in may show: whose it is, the server it is on, and the address it always has.
 */
final class SignInDetails extends JournalData
{
    /**
     * @param  Option<string>  $username
     * @param  Option<string>  $server
     * @param  Option<string>  $address
     */
    public function __construct(
        public readonly Option $username = new None(),
        public readonly Option $server = new None(),
        public readonly Option $address = new None(),
    ) {}
}
