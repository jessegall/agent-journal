<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\SettingDeclaration;

/**
 * A model a provider's driver runs, such as Claude's sonnet.
 */
interface DriverModel
{
    /**
     * The value the model is stored and passed under.
     */
    public function key(): string;

    /**
     * What the model is called on a screen.
     */
    public function label(): string;

    /**
     * The least level of work, from 1 to 5, the model is for: what a user chose, or else the model's own.
     */
    public function level(Settings $settings): int;

    /**
     * The setting in which a user gives the model another level.
     */
    public function levelSetting(): SettingDeclaration;

    /**
     * The hardest work, from 1 to 5, the model is handed by itself: what a user chose, or else the model's own, and
     * never below its level.
     */
    public function reach(Settings $settings): int;

    /**
     * The setting in which a user gives the model another reach.
     */
    public function reachSetting(): SettingDeclaration;
}
