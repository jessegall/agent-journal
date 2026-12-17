<?php

declare(strict_types=1);

namespace Tests\Fixtures\GlobalImports;

use stdClass;

final class Namespaced
{
    public function row(): stdClass
    {
        return new stdClass();
    }
}
