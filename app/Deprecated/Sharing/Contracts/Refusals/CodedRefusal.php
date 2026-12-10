<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Contracts\Refusals;

use App\Deprecated\States\Engine\Enums\RefusalCode;

/**
 * A refusal an MCP caller is shown with its code; its exception message is the safe text it reads.
 *
 * @deprecated
 */
interface CodedRefusal
{
    /**
     * The code a caller distinguishes this refusal by.
     */
    public function refusalCode(): RefusalCode;
}
