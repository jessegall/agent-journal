<?php

declare(strict_types=1);

namespace App\Profiles\Contracts;

use App\Profiles\Data\ProfileKey;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

interface ScriptEditorConversationContribution
{
    public function panel(): string|Optional;

    public function conversation(ProfileKey $profile): Data|Optional;
}
