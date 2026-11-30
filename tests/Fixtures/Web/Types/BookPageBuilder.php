<?php

declare(strict_types=1);

namespace Tests\Fixtures\Web\Types;

use App\Http\Components\Text\LayoutText;
use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceContext;

final class BookPageBuilder implements ContextPageBuilder
{
    private int $buildCount = 0;

    public function build(SurfaceContext $context): BookBuiltPage
    {
            $this->buildCount++;

        return BookBuiltPage::from([
            'key' => 'book',
            'title' => $context->visit()->getPathInfo().' #'.$this->buildCount,
            'root' => LayoutText::build()->key('title')->text('Book')->finish(),
        ]);
    }
}
