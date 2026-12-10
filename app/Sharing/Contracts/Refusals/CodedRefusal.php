<?php

declare(strict_types=1);

namespace App\Sharing\Contracts\Refusals;

use App\States\Engine\Enums\RefusalCode;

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
