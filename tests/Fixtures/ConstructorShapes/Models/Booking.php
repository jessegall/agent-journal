<?php

declare(strict_types=1);

namespace Tests\Fixtures\ConstructorShapes\Models;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Database\Eloquent\Model;

/**
 * A model whose first constructor always makes its row and whose others may not.
 */
final class Booking extends Model
{
    public static function open(string $title): self
    {
        $booking = new self();
        $booking->title = $title;
        $booking->save();

        return $booking;
    }

    public static function reserve(string $title): self|null
    {
        $booking = new self();
        $booking->title = $title;

        if (! $booking->insertIfAbsent()) {
            return null;
        }

        return $booking;
    }

    /**
     * @return Option<self>
     */
    public static function claim(string $title): Option
    {
        $booking = new self();
        $booking->title = $title;

        if (! $booking->insertIfAbsent()) {
            return None::create();
        }

        return new Some($booking);
    }

    public static function stamp(string $title): void
    {
        $booking = new self();
        $booking->title = $title;
        $booking->insertIfAbsent();
    }

    public static function copy(string $title): self
    {
        return self::firstOrCreate(['title' => $title]);
    }
}
