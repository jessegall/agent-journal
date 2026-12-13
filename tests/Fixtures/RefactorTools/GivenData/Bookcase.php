<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\GivenData;

use App\Engine\Domains\RootModel;
use Override;
use Spatie\LaravelData\Resource;

final class Bookcase extends RootModel
{
    public static function create(string $ownerId, ShelfData $data): self
    {
        $bookcase = new self();
        $bookcase->owner_id = $ownerId;
        $bookcase->number = 1;
        $bookcase->fillFromData($data);
        $bookcase->save();

        return $bookcase;
    }

    public static function createNamed(ShelfData $data): self
    {
        $bookcase = new self();
        $bookcase->title = 'Bookcase';
        $bookcase->fillFromData($data);
        $bookcase->save();

        return $bookcase;
    }

    #[Override]
    public function asResource(): Resource
    {
        return BookcaseResource::from($this);
    }
}
