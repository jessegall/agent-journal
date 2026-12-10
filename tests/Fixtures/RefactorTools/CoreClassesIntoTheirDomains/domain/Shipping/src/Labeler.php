<?php

declare(strict_types=1);

namespace Domain\Shipping;

use App\Http\Pages\ShelfPage;
use App\Support\Resolver\Scopes\ShelfScope;
use App\Warehouse\Dtos\SharedTag;
use App\Warehouse\Dtos\ShelfLabel;

final readonly class Labeler
{
    public function __construct(
        private ShelfLabel $label,
        private SharedTag $tag,
        private ShelfPage $page,
        private ShelfScope $scope,
    ) {}
}
