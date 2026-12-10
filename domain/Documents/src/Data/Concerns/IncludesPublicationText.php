<?php

declare(strict_types=1);

namespace Domain\Documents\Data\Concerns;

use Spatie\LaravelData\Attributes\Computed;

/**
 * @deprecated
 */
trait IncludesPublicationText
{
    #[Computed]
    public string $title {
        get => $this->publicationText->title;
    }

    #[Computed]
    public string $abstract {
        get => $this->publicationText->abstract;
    }

    #[Computed]
    public string $body {
        get => $this->publicationText->body;
    }
}
