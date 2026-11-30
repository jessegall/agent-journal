<?php

declare(strict_types=1);

namespace App\Http\Pages\Publication;

use App\Http\Components\Component\Component;

abstract class PublicationBody extends Component
{
    abstract protected function shown(): Component;

    public function builtChildren(): iterable
    {
        yield $this->shown();
    }
}
