<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\ForgetShareSecret;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Has a link forget where an erased key was sealed.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class ForgetShareSecretCommand extends Command
{
    public function __construct(public string $linkId, public string $secretReference) {}
}
