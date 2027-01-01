<?php

declare(strict_types=1);

namespace Domain\Notifications\Contracts;

use App\Engine\Options\Option;
use App\Http\Data\PageActionData;

/**
 * Something another domain offers to do about a notification it wrote.
 */
interface NotificationActionSource
{
    /**
     * The action for the occurrence of the notification; none when the domain has nothing to do about it.
     *
     * @param  string  $occurrence
     * @return Option<PageActionData>
     */
    public function actionFor(string $occurrence): Option;
}
