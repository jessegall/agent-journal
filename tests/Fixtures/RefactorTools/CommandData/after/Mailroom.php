<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandData;

use Illuminate\Http\Request;

final class Mailroom
{
    public function weighed(string $label): ParcelData
    {
        return ParcelData::new(trim($label), 4);
    }

    /**
     * @param  list<string>  $stamps
     */
    public function stamped(array $stamps): ParcelData
    {
        return ParcelData::new('Books', stamps: $stamps);
    }

    public function sent(Request $request): ParcelData
    {
        return ParcelData::from($request);
    }
}
