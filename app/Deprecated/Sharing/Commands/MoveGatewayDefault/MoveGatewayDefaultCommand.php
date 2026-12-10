<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\MoveGatewayDefault;

use App\Deprecated\Sharing\SharingCommand;

/**
 * Makes a set-up gateway revision the default in place of every other default. Only making a gateway the default and
 * configuring a gateway as the default run it, under the installation lock they hold.
 *
 * @extends SharingCommand<null>
 *
 * @deprecated
 */
final readonly class MoveGatewayDefaultCommand extends SharingCommand
{
    public function __construct(public string $configurationId) {}
}
