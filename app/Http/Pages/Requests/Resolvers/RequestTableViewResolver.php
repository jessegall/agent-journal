<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests\Resolvers;

use App\Http\Pages\Requests\Partials\RequestTableViewData;
use App\Http\Pages\Requests\Resolvers\Support\RequestTableReader;
use App\Web\Contracts\PropertyResolver;
use App\Web\Creation\SurfaceContext;

/** @implements PropertyResolver<RequestTableViewData> */
final readonly class RequestTableViewResolver implements PropertyResolver
{
    public function __construct(private RequestTableReader $reader) {}

    public function resolve(SurfaceContext $context): RequestTableViewData
    {
        return $this->reader->pageFor($context->validatedSlotInput(RequestTableInput::class), $context->tableSlot());
    }
}
