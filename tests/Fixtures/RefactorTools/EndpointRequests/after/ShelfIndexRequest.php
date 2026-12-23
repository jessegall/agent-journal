<?php

declare (strict_types=1);
namespace Tests\Fixtures\RefactorTools\EndpointRequests;

use Illuminate\Container\Attributes\Scoped;
#[Scoped]
final class ShelfIndexRequest extends ShelfRequest
{
}
