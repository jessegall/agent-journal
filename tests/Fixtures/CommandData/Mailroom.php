<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandData;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;

final class Mailroom
{
    public function keyed(): ParcelData
    {
        return ParcelData::from(['label' => 'Books']);
    }

    public function constructed(): ParcelData
    {
        return new ParcelData('Books');
    }

    public function collected(): Collection
    {
        return ParcelData::collect([['label' => 'Books']], Collection::class);
    }

    public function own(Request $request): array
    {
        return [ParcelData::new('Books', 2), ParcelData::from($request)];
    }
}
