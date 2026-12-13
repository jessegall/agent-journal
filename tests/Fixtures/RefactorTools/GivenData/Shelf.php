<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\GivenData;

use App\Engine\Domains\RootModel;
use Override;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Resource;

final class Shelf extends RootModel
{
    public static function create(ShelfData $data): self
    {
        $shelf = new self();
        $shelf->number = 1;
        $shelf->title = $data->title;
        $shelf->note = $data->note;
        $shelf->save();

        return $shelf;
    }

    public function updateWith(ShelfData $data): void
    {
        if (! $data->title instanceof Optional) {
            $this->title = $data->title;
        }

        if (! $data->note instanceof Optional) {
            $this->note = $data->note;
        }

        $this->save();
    }

    public function rename(ShelfData $data): void
    {
        $this->fillFromData($data);
        $this->save();
    }

    public function annotate(ShelfData $data): void
    {
        $this->note = $data->note;
        $this->save();
    }

    #[Override]
    public function asResource(): Resource
    {
        return ShelfResource::from($this);
    }
}
