<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Asks\Contracts\AskReader;
use App\Http\Pages\AskInbox\AskInboxIndex;
use App\Http\Pages\AskInbox\AskInboxPageData;
use App\Web\Creation\Contracts\PageBuilder;
use Illuminate\Http\Request;

final readonly class AskInboxPageBuilder implements PageBuilder
{
    public function __construct(private AskReader $asks, private AskInboxIndex $layout) {}

    public function build(Request $visit): AskInboxPageData
    {
        return AskInboxPageData::build()->shown($this->layout->of($this->asks->inbox(), '', []))->finish();
    }
}
