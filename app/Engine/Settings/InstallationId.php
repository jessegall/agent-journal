<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use App\Engine\Settings\Models\SettingValue;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The one id this installation keeps for good, so what it made outside its database can be found by it.
 */
#[Scoped]
final readonly class InstallationId implements Contracts\InstallationId
{
    /**
     * The key its value is stored under, which no setting declares, so no page or tool shows or changes it.
     */
    public const string KEY = 'installation.id';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function value(): string
    {
        $setting = SettingValue::query()->withKey(self::KEY)->firstOrFail();

        return $setting->text();
    }
}
