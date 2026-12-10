<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Contracts;

use App\Deprecated\Support\Data\RecordIdentity;
use PhpOption\Option;

/**
 * A share command whose reads run in the projects its shared record reaches: it names the record, or the stored
 * preview of it it works from.
 *
 * @deprecated
 */
interface ShareScopeCommand
{
    /**
     * The record shared, when the command names it.
     *
     * @return Option<RecordIdentity>
     */
    public function namedShareRoot(): Option;

    /**
     * The preview the command works from, when it names one.
     *
     * @return Option<string>
     */
    public function sharePreviewId(): Option;
}
