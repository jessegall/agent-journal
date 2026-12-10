<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\ReadShare;

use App\Deprecated\Bus\Attributes\NeedsOneSnapshot;
use App\Deprecated\Sharing\SharingCommand;
use App\Deprecated\Sharing\Support\SharedPage;

/**
 * One public read of a share, run by the system for the share bridge: the permit it was given, the path from the
 * shared record, where a page of children goes on, and whether only the head is wanted. The approved links, record
 * contents and related records are read without locking each row.
 *
 * @extends SharingCommand<SharedPage>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
final readonly class ReadShareCommand extends SharingCommand
{
    public function __construct(
        public string $permitReference,
        public string $path,
        public string|null $cursor,
        public bool $isHead,
    ) {}
}
