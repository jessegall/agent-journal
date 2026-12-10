<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery;

/** The broad page change the journal retired, kept only so its fixtures read as the code they stand for. */
final readonly class PageChanged
{
    /**
     * @param  list<string>  $userIds
     */
    public function __construct(public array $userIds) {}
}
