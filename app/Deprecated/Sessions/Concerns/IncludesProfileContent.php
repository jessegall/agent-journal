<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Concerns;

use App\Deprecated\Access\Data\SessionAuthorization;
use App\Agents\Enums\ModelTier;
use App\Deprecated\Sessions\Data\ProfileDriverDefaultSet;
use App\Deprecated\Sessions\Data\ProfileStartPolicy;
use Spatie\LaravelData\Attributes\Computed;

/**
 * @deprecated
 */
trait IncludesProfileContent
{
    #[Computed]
    public string $instructions {
        get => $this->content->instructions;
    }

    #[Computed]
    public ModelTier $preferredTier {
        get => $this->content->preferredTier;
    }

    #[Computed]
    public ProfileStartPolicy $start {
        get => $this->content->start;
    }

    #[Computed]
    public SessionAuthorization $authorization {
        get => $this->content->authorization;
    }

    #[Computed]
    public ProfileDriverDefaultSet $driverDefaults {
        get => $this->content->driverDefaults;
    }
}
