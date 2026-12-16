<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ConstantDocBlocks;

/**
 * A lamp on a desk.
 */
final class DeskLamp
{
    /**
     * The command that turns the lamp on.
     */
    private const string ON_COMMAND = 'lamp on';

    /**
     * The status file.
     */
    private const string STATUS_FILE = 'lamp.json';
}

final class FloorLamp
{
    private const int HEIGHT = 180;

    public function height(): int
    {
        return self::HEIGHT;
    }
}

final class WallLamp
{
    /**
     * The watts.
     */
    private const int WATTS = 40;

    /**
     * How much the lamp draws.
     */
    public function watts(): int
    {
        return self::WATTS;
    }
}
