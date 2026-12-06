<?php

declare(strict_types=1);

namespace App\Profiles\Concerns;

use App\Profiles\Data\ProfileBase;
use App\Profiles\Data\ProfileStartPolicy;
use App\Profiles\Data\ProfileAuthorization;
use App\Profiles\Data\ProfileDriverDefaultSet;
use App\Profiles\Enums\ModelTier;
use Spatie\LaravelData\Attributes\Computed;

trait IncludesProfileContent
{
    #[Computed]
    public ProfileBase $base {
        get => $this->content->base;
    }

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
    public ProfileAuthorization $authorization {
        get => $this->content->authorization;
    }

    #[Computed]
    public ProfileDriverDefaultSet $driverDefaults {
        get => $this->content->driverDefaults;
    }
}
