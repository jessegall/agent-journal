<?php

declare(strict_types=1);

namespace Tests\Fixtures\GivenData;

use App\Engine\Domains\RootModel;
use Override;
use Spatie\LaravelData\Resource;

final class Drawer extends RootModel
{
    public static function create(ShelfData $data): self
    {
        $drawer = new self();
        $drawer->title = trim($data->title);
        self::assertNote($data->note);
        $drawer->save();

        return $drawer;
    }

    #[Override]
    public function asResource(): Resource
    {
        return DrawerResource::from($this);
    }
}
