<?php

declare(strict_types=1);

namespace App\States\Contracts;

use App\Drivers\Hooks\Enums\ReplyType;

/**
 * What a state answers to a hook: delegate, allow, deny, prevent the stop or rewrite.
 *
 * @deprecated
 */
interface Reply
{
    /**
     * Whether the answer allows, denies, rewrites or passes on.
     */
    public function type(): ReplyType;
}
