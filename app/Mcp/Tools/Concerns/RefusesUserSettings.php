<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Concerns;

use App\Engine\Bus\Command;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Settings\SettingDeclarationRegistry;
use Laravel\Mcp\Request;
use Override;

/**
 * A settings tool that refuses a setting only a user may change.
 */
trait RefusesUserSettings
{
    public function __construct(private readonly SettingDeclarationRegistry $declarations) {}

    /**
     * The command for the setting the arguments name; a setting only a user may change is refused.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $key = $request->string('key')->toString();
        $forUsers = $this->declarations->find($key)->filter(self::isForUsers(...));
        $isForUsers = $forUsers->isDefined();

        if ($isForUsers) {
            throw SettingRefused::forUsers($key);
        }

        return parent::commandFor($request);
    }

    /**
     * Whether only a user may change the setting.
     */
    private static function isForUsers(SettingDeclaration $declaration): bool
    {
        return $declaration->isForUsers;
    }
}
