<?php

declare(strict_types=1);

namespace App\Http\Pages\AskInbox;

use App\Asks\Contracts\AskReader;
use App\Http\Pages\AskInbox\Index as AskInboxPageData;
use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceContext;

final readonly class IndexBuilder implements ContextPageBuilder
{
    public function __construct(private AskReader $asks, private AskInboxIndex $layout) {}

    public function build(SurfaceContext $context): AskInboxPageData
    {
        return AskInboxPageData::build()->shown($this->layout->of($this->asks->inbox(), '', []))->finish();
    }
}
