<?php

declare(strict_types=1);

namespace App\Http\Layouts\Concerns;

use App\Http\Data\EditorTextData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A page of an editor that shows its text as it was in one of its versions, which nothing changes any more.
 */
trait ShowsTextVersion
{
    #[Computed]
    public ClosureLazy|EditorTextData $text {
        get => Lazy::closure($this->textOf(...));
    }
}
