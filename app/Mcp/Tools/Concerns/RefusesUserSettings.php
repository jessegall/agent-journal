<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Concerns;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Command;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Settings\SettingDeclarationRegistry;
use Laravel\Mcp\Request;
use Override;

/**
 * A settings tool that refuses a setting nobody declares now or only a user may change, and an agent of no owner.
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
        $declaration = $this->declarations->find($key)->getOrThrow(SettingRefused::undeclared($key));

        if ($declaration->isForUsers) {
            throw SettingRefused::forUsers($key);
        }

        if (! $this->owners->standBehind($this->current->actor())) {
            throw SettingRefused::forOwners($key);
        }

        return parent::commandFor($request);
    }
}
