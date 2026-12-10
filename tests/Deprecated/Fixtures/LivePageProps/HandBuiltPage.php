<?php

declare(strict_types=1);

namespace Tests\Fixtures\LivePageProps;

use App\Deprecated\Http\Contracts\LiveValueMarker;
use App\Http\Pages\PageObject;

final class HandBuiltPage extends PageObject
{
    public function component(): string
    {
        return 'notes/HandBuilt';
    }

    /**
     * @return array<string, mixed>
     */
    protected function extraProps(LiveValueMarker $live): array
    {
        return [
            'notes' => $live->value(fn () => []),
        ];
    }
}
