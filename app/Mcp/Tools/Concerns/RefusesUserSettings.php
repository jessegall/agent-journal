<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Concerns;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Command;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Settings\SettingDeclarationRegistry;
use Laravel\Mcp\Request;
use Override;

/**
 * A settings tool that refuses a setting only a user may change, and an agent that works for no owner of the journal.
 */
trait RefusesUserSettings
{
    public function __construct(
        private readonly SettingDeclarationRegistry $declarations,
        private readonly JournalOwners $owners,
        private readonly CurrentActor $current,
    ) {}

    /**
     * The command for the setting the arguments name, once the actor may change it.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $key = $request->string('key')->toString();
        $forUsers = $this->declarations->find($key)->filter(self::isForUsers(...));

        if ($forUsers->isDefined()) {
            throw SettingRefused::forUsers($key);
        }

        if (! $this->owners->standBehind($this->current->actor())) {
            throw SettingRefused::forOwners($key);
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
