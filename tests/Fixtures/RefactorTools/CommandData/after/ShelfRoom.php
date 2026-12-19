<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandData;

use Illuminate\Http\Request;

final class ShelfRoom
{
    public function empty(): CreateShelfData
    {
        return CreateShelfData::new();
    }

    /**
     * @param  array<string, mixed>  $values
     * @return CreateShelfData
     */
    public function filled(array $values): CreateShelfData
    {
        return CreateShelfData::validateAndCreate([...$values, 'title' => 'Poems']);
    }

    public function forParcel(ParcelData $parcel): CreateShelfData
    {
        return CreateShelfData::fromParcelData($parcel);
    }

    public function requested(Request $request): CreateShelfData
    {
        return CreateShelfData::from($request);
    }
}
