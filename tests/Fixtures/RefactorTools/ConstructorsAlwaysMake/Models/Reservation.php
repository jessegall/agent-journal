<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ConstructorsAlwaysMake\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A model whose first constructor may give back no row and whose second always makes its row.
 */
final class Reservation extends Model
{
    public static function reserve(string $title): self|null
    {
        $reservation = new self();
        $reservation->title = $title;

        if (! $reservation->insertIfAbsent()) {
            return null;
        }

        return $reservation;
    }

    public static function open(string $title): self
    {
        $reservation = new self();
        $reservation->title = $title;
        $reservation->save();

        return $reservation;
    }
}
