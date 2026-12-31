<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ForgetLinkSecret;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Artifacts\Commands\ArtifactCommand;

/**
 * Lets the link of an artifact forget where a secret was sealed, once that secret is erased.
 *
 * @extends ArtifactCommand<null>
 */
#[InternalCommand]
final readonly class ForgetLinkSecretCommand extends ArtifactCommand
{
    public function __construct(public string $artifactId, public string $secretReference) {}
}
