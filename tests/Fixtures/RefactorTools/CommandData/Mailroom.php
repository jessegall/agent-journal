<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandData;

use Illuminate\Http\Request;

final class Mailroom
{
    public function weighed(string $label): ParcelData
    {
        return ParcelData::from([
            'weight' => 4,
            'label' => trim($label),
        ]);
    }

    /**
     * @param  list<string>  $stamps
     */
    public function stamped(array $stamps): ParcelData
    {
        return ParcelData::from(['label' => 'Books', 'stamps' => $stamps]);
    }

    public function sent(Request $request): ParcelData
    {
        return ParcelData::from($request);
    }
}
