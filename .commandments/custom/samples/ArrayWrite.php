<?php

declare(strict_types=1);

namespace Samples;

use Illuminate\Database\Eloquent\Model;

/**
 * A model that writes rows through arrays, beside a property write and a mass update of the rows a query chose.
 *
 * @property string $title
 * @property string $state
 */
final class ArrayWriteVoucher extends Model
{
    public static function created(string $title): self
    {
        // @sin ArrayWriteDetector
        return self::query()->create(['title' => $title]);
    }

    public static function built(string $title): self
    {
        // @sin ArrayWriteDetector
        return new self(['title' => $title]);
    }

    public static function found(string $title): self
    {
        // @sin ArrayWriteDetector
        return self::query()->firstOrCreate(['title' => $title]);
    }

    public static function assigned(string $title): self
    {
        // @righteous ArrayWriteDetector
        $voucher = new self();
        $voucher->title = $title;
        // @righteous ArrayWriteDetector
        $voucher->save();

        return $voucher;
    }

    public static function closeAll(): void
    {
        // @righteous ArrayWriteDetector
        self::query()->where('state', 'open')->update(['state' => 'closed']);
    }

    public function rename(string $title): void
    {
        // @sin ArrayWriteDetector
        $this->update(['title' => $title]);
    }

    public function retitle(string $title): void
    {
        // @sin ArrayWriteDetector
        $this->fill(['title' => $title]);
        $this->save();
    }
}

/**
 * A value class built from an array, which is no row and passes.
 */
final readonly class ArrayWriteLabel
{
    /**
     * @param  list<string>  $words
     */
    private function __construct(public array $words) {}

    public static function of(string $text): self
    {
        // @righteous ArrayWriteDetector
        return new self([$text]);
    }
}
