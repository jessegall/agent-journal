<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OneValueBuilds;

/**
 * Builds lamp changes from one value: a status is found; a label, two values and a status read from a variable are
 * left.
 */
final class LampSwitch
{
    public function off(): UpdateLampData
    {
        return UpdateLampData::from(['status' => LampStatus::Off]);
    }

    public function relabel(string $label): UpdateLampData
    {
        return UpdateLampData::from(['label' => $label]);
    }

    public function both(): UpdateLampData
    {
        return UpdateLampData::from(['status' => LampStatus::On, 'label' => 'Desk']);
    }

    public function to(LampStatus $status): UpdateLampData
    {
        return UpdateLampData::from(['status' => $status]);
    }
}
