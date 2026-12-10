<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildPages;

final class RecordRequest
{
    use ReadsSelectedTab;

    public function showsHistory(): bool
    {
        return $this->selectedTab() === 'history';
    }
}
