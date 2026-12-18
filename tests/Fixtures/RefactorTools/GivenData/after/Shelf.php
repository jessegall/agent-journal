<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\GivenData;

use App\Engine\Domains\RootModel;
use Override;
use Spatie\LaravelData\Resource;

final class Shelf extends RootModel
{
    public static function create(ShelfData $data): self
    {
        $shelf = new self();
        $shelf->fillFromData($data);
        $shelf->number = 1;
        $shelf->save();

        return $shelf;
    }

    public function updateWith(ShelfData $data): void
    {
        $this->fillFromData($data);
        $this->save();
    }

    public function rename(ShelfData $data): void
    {
        $this->fillFromData($data);
        $this->save();
    }

    public function annotate(ShelfData $data): void
    {
        $this->fillColumnsFrom($data, 'note');
        $this->save();
    }

    #[Override]
    public function asResource(): Resource
    {
        return ShelfResource::from($this);
    }
}
