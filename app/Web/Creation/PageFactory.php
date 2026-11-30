<?php

declare(strict_types=1);

namespace App\Web\Creation;

use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Http\Components\Page\Page;

/** @extends SurfaceFactory<ContextPageBuilder> */
final class PageFactory extends SurfaceFactory
{
    public function __construct()
    {
        parent::__construct('page', ContextPageBuilder::class, Page::class);
    }
}
