<?php

declare(strict_types=1);

namespace App\Support;

use App\Support\Data\RecordIdentity;

/**
 * The record whose published content a share shows, read after its path and authority were checked.
 *
 * @deprecated
 */
final readonly class ShareContentRequest
{
    public function __construct(public RecordIdentity $record) {}
}
