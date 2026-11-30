<?php

declare(strict_types=1);

namespace App\Web\Creation;

use App\Http\Components\Page\Page;
use App\Web\Creation\Contracts\ContextPageBuilder;

/** @extends SurfaceFactory<ContextPageBuilder> */
final class PageFactory extends SurfaceFactory
{
    public function __construct()
    {
        parent::__construct('page', ContextPageBuilder::class, Page::class);
    }
}
