<?php

declare(strict_types=1);

namespace Tests\Fixtures\EndpointRequests;

use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\PageRequest;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A page that asks for the base request of its address only.
 */
#[PageRequest(ShelfShowRequest::class)]
final class ShelfShowPage extends PageObject
{
    #[Hidden, FromContainer(ShelfRequest::class)]
    public ShelfRequest $request;

    /**
     * The class of the request the page was given, and the shelf it names.
     */
    #[Computed]
    public ClosureLazy|string $shelf {
        get => Lazy::closure(fn (): string => class_basename($this->request).' of '.$this->request->shelf());
    }

    #[Override]
    public function component(): string
    {
        return 'shelf/Index';
    }
}
