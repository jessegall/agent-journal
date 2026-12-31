<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why a provider does not answer now, which passes by itself.
 */
enum ProviderTrouble: string
{
    use ComparesSelf;

    case Overloaded = 'overloaded';
    case TooManyRequests = 'too_many_requests';
    case Unreachable = 'unreachable';

    /**
     * It took the request and sent no answer since.
     */
    case Silent = 'silent';
}
