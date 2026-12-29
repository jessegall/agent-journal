<?php

declare(strict_types=1);

namespace App\Engine\Settings\Contracts;

use App\Engine;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Settings\Data\SettingData;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Settings\SettingDeclaration;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The value of every declared setting: what a user gave it, or its default.
 */
#[Scoped]
#[Bind(Engine\Settings\Settings::class)]
interface Settings
{
    /**
     * The value of a setting that holds a number, its default when none is stored.
     *
     * @param  string  $key
     * @return int
     *
     * @throws SettingRefused when the setting holds no number
     */
    public function numberOf(string $key): int;

    /**
     * The value of a setting that holds text or one of its choices, its default when none is stored.
     *
     * @param  string  $key
     * @return string
     *
     * @throws SettingRefused when the setting holds no text
     */
    public function textOf(string $key): string;

    /**
     * The value of a setting that is a switch, its default when none is stored.
     *
     * @param  string  $key
     * @return bool
     *
     * @throws SettingRefused when the setting is no switch
     */
    public function switchOf(string $key): bool;

    /**
     * The value of a setting that holds a list of whole numbers, its default when none is stored.
     *
     * @param  string  $key
     * @return list<int>
     *
     * @throws SettingRefused when the setting holds no list
     */
    public function listOf(string $key): array;

    /**
     * These declared settings with their values, in their order.
     *
     * @param  list<SettingDeclaration>  $declarations
     * @return list<SettingData>
     */
    public function of(array $declarations): array;

    /**
     * Whether a switch is on; off while no running domain declares it, as a switch of a domain that is off does nothing.
     */
    public function isOn(string $key): bool;

    /**
     * Every declared setting with its value.
     *
     * @return list<SettingData>
     */
    public function all(): array;

    /**
     * Every declared setting of the group with its value, in the order they are declared.
     *
     * @param  SettingGroup  $group
     * @return list<SettingData>
     */
    public function ofGroup(SettingGroup $group): array;

    /**
     * The settings the domain declares with their values while it runs; none while it is off, as only a running
     * domain's settings can change.
     *
     * @param  Domain  $domain
     * @return list<SettingData>
     */
    public function ofDomain(Domain $domain): array;
}
