<?php

declare(strict_types=1);

namespace Domain\Profiles\Values;

use App\Sessions\Support\StartProfileKey;

/** Identifies the profile whose stored revisions, drafts and settings are managed. */
final readonly class ProfileKey extends StartProfileKey {}
