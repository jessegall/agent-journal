<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Files\Contracts\Files;
use App\Files\Enums\Place;
use App\Values\FilePath;

/**
 * Whether a provider's real Connect round trip has been recorded: Connect is offered for a provider only once its
 * exchange and identity read play from a recording, never from answers written by hand.
 */
final readonly class IntegrationRecordings
{
    public const string FOLDER = 'resources/recordings/integrations';

    public function __construct(private Files $files) {}

    public function hasRoundTrip(string $provider): bool
    {
        return $this->files->isFolder(FilePath::in(Place::Project, self::FOLDER."/{$provider}"));
    }
}
