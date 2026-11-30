<?php

declare(strict_types=1);

namespace App\Http\Components\Layout;

use App\Http\Components\Component\Component;
use App\Web\Creation\Exceptions\MissingFields;

final class LayoutTreeFields
{
    private Component $root;

    public function root(Component $root): self
    {
        $this->root = $root;

        return $this;
    }

    public function finish(): LayoutTree
    {
        if (! isset($this->root)) {
            throw MissingFields::forType(LayoutTree::class, 'root');
        }

        return new LayoutTree(
            root: $this->root,
        );
    }
}
