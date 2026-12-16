<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageRequestReads\Http\Resolvers;

use Illuminate\Http\Request;

final readonly class ShelfResolver
{
    public function __construct(private Request $request) {}

    public function resolve(): string
    {
        $shelf = (string) $this->request->query('shelf');

        return $shelf.$this->request->route()?->getName();
    }
}
