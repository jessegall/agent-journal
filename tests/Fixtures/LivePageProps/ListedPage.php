<?php

declare(strict_types=1);

namespace Tests\Fixtures\LivePageProps;

use App\Http\Pages\PageObject;

final class ListedPage extends PageObject
{
    public string $note = '';

    public function component(): string
    {
        return 'notes/Listed';
    }

    /**
     * @return list<string>
     */
    protected function liveProps(): array
    {
        return ['note'];
    }
}
