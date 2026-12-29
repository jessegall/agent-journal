<?php

declare(strict_types=1);

namespace App\Mcp\Contracts;

use App\Engine\Options\Option;
use Laravel\Mcp\Request;

/**
 * A tool whose answer to a call that went through can carry one more line.
 */
interface AddsRemark
{
    /**
     * The line that stands below the answer; none for a call with nothing to add.
     *
     * @param  Request  $request
     * @return Option<string>
     */
    public function remarkFor(Request $request): Option;
}
