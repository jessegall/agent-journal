<?php

namespace Extension\ReaderShapes;

use App\Engine\Utils\Contracts\Reader;

final class GoodReader implements Reader
{
    public function read(): int { return 1; }
}

final class BrokenReader
{
    public function answer(): int { return 1; }
}
