<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildPages;

/**
 * What a request reads when a tab is chosen by a value instead of by its own address.
 */
trait ReadsSelectedTab
{
    public function selectedTab(): string
    {
        return 'history';
    }
}
