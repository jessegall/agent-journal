<?php

declare(strict_types=1);

namespace App\Profiles\Commands\Concerns;

use App\Profiles\Models\Profile;
use App\Profiles\Models\ScriptEditorBinding;

/** @phpstan-require-implements \App\Bus\Contracts\RecordCommand */
trait TargetsScriptProfile
{
    public function subject(): Profile
    {
        $profile = Profile::findLockedByKey($this->profile);
        $actor = $this->dispatchedBy();

        if ($actor->isAgent()) {
            ScriptEditorBinding::requireForAgent($this->profile, $actor);
        }

        return $profile;
    }
}
