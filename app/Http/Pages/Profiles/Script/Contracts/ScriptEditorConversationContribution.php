<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Script\Contracts;

use App\Profiles\Data\ProfileKey;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

interface ScriptEditorConversationContribution
{
    /**
     * The panel the script editor page shows beside the conversation.
     */
    public function panel(): string|Optional;

    /**
     * The label of the panel's tab beside the script; empty when no panel is given.
     */
    public function panelLabel(): string;

    /**
     * The conversation of the script editor for the profile, when it has one.
     */
    public function conversation(ProfileKey $profile): Data|Optional;
}
