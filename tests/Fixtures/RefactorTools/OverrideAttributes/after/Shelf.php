<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OverrideAttributes;

use ArrayObject;
use Countable;
use JsonSerializable;
use Override;

final class Shelf extends ArrayObject implements Countable
{
    public function __construct()
    {
        parent::__construct([]);
    }

    #[Override]
    public function count(): int
    {
        return 3;
    }

    /**
     * What stands on the shelf.
     */
    public function titles(): array
    {
        return [];
    }

    #[Override]
    public function getFlags(): int
    {
        return 0;
    }

    private function offset(): int
    {
        return 0;
    }

    /**
     * A shelf that holds one book.
     */
    public function single(): Countable
    {
        return new class implements Countable
        {
            #[Override]
            public function count(): int
            {
                return 1;
            }
        };
    }
}

enum ShelfSize: string implements JsonSerializable
{
    case Small = 'small';

    #[Override]
    public function jsonSerialize(): string
    {
        return $this->value;
    }
}
