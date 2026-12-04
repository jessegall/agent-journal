<?php

declare(strict_types=1);

namespace App\Profiles\Contracts;

use App\Profiles\Data\ProfileKey;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

interface ScriptEditorConversationContribution
{
    public function panel(): string|Optional;

    /**
     * The label of the panel's tab beside the script; empty when no panel is given.
     */
    public function panelLabel(): string;

    public function conversation(ProfileKey $profile): Data|Optional;
}
