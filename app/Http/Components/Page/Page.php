<?php

declare(strict_types=1);

namespace App\Http\Components\Page;

use App\Http\Components\Component\Component;

abstract class Page extends Component
{
    public function __construct(string $key, public readonly string $title)
    {
        parent::__construct($key);
    }
}
