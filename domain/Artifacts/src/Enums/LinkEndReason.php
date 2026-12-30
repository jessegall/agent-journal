<?php

declare(strict_types=1);

namespace Domain\Artifacts\Enums;

/**
 * Why a link no longer opens.
 */
enum LinkEndReason: string
{
    case Ended = 'ended';
    case Expired = 'expired';
    case AddressLeft = 'address-left';
    case AccountGone = 'account-gone';
    case Updated = 'updated';
}
