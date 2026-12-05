<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildPages;

final class RecordRequest
{
    use ReadsChosenTab;

    public function showsHistory(): bool
    {
        return $this->chosenTab() === 'history';
    }
}
