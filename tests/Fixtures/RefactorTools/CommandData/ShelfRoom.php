<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandData;

use Illuminate\Http\Request;

final class ShelfRoom
{
    public function empty(): CreateShelfData
    {
        return CreateShelfData::from([]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return CreateShelfData
     */
    public function filled(array $values): CreateShelfData
    {
        return CreateShelfData::from([...$values, 'title' => 'Poems']);
    }

    public function forParcel(ParcelData $parcel): CreateShelfData
    {
        return CreateShelfData::from($parcel);
    }

    public function requested(Request $request): CreateShelfData
    {
        return CreateShelfData::from($request);
    }
}
