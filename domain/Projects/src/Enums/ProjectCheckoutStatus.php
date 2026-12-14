<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a checkout stands: being prepared, ready to work in, failed with a reason, or ended when its actor got another one.
 */
enum ProjectCheckoutStatus: string
{
    use ComparesSelf;
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Failed = 'failed';
    case Ended = 'ended';

    /**
     * What the checkout's status is called on a card and in the project's reader.
     */
    public function label(): string
    {
        return match ($this) {
            self::Preparing => __('projects.checkout_card.status.preparing'),
            self::Ready => __('projects.checkout_card.status.ready'),
            self::Failed => __('projects.checkout_card.status.failed'),
            self::Ended => __('projects.checkout_card.status.ended'),
        };
    }
}
