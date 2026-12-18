<?php

declare(strict_types=1);

namespace Tests\Fixtures\SingleEvents;

use App\Engine\Bus\Concerns\RaisesEvents;
use Illuminate\Database\Eloquent\Model;

/**
 * A lamp whose create and changes raise one event each, but for two that raise two and one that raises one per bulb.
 */
final class Lamp extends Model
{
    use RaisesEvents;

    public static function create(): self
    {
        $lamp = new self();

        $lamp->save();

        $lamp->raise(new LampCreated());

        return $lamp;
    }

    public function light(): void
    {
        $this->save();

        $this->raise(new LampCreated());
        $this->raise(new LampLit());
    }

    public function toggle(bool $isOn): void
    {
        $this->save();

        if ($isOn) {
            $this->raise(new LampLit());
        } else {
            $this->raise(new LampDimmed());
        }
    }

    public function dim(bool $isQuiet): void
    {
        $this->save();

        if ($isQuiet) {
            $this->raise(new LampDimmed());

            return;
        }

        $this->raise(new LampLit());
    }

    public function lightUp(bool $isBright): void
    {
        $this->save();

        if ($isBright) {
            $this->raise(new LampLit());
        }

        $this->raise(new LampDimmed());
    }

    /**
     * @param  list<int>  $bulbs
     */
    public function lightBulbs(array $bulbs): void
    {
        $this->save();

        foreach ($bulbs as $bulb) {
            $this->raise(new LampLit());
        }
    }

    /**
     * @param  list<int>  $bulbs
     */
    public function lightFirstBulb(array $bulbs): void
    {
        foreach ($bulbs as $bulb) {
            $this->raise(new LampLit());

            return;
        }

        $this->raise(new LampDimmed());
    }

    /**
     * @param  list<self>  $lamps
     */
    public function dimAll(array $lamps): void
    {
        foreach ($lamps as $lamp) {
            $lamp->save();
            $lamp->raise(new LampDimmed());
        }
    }

    public static function createLit(): self
    {
        $lamp = new self();

        $lamp->save();

        $lamp->raise(new LampCreated());
        $lamp->toggle(true);

        return $lamp;
    }

    public function end(bool $isQuiet): void
    {
        $this->dim($isQuiet);

        $this->raise(new LampDimmed());
    }

    public function change(string $change): void
    {
        match ($change) {
            'toggle' => $this->toggle(false),
            'dim' => $this->dim(true),
        };
    }

    public function dimAgain(self $other): void
    {
        $other->dim(true);

        $this->dimAgain($other);
        $this->dim(false);
    }
}
