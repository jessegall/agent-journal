<?php

declare(strict_types=1);

namespace App\Engine\Data;

/**
 * An icon that an extension brings, named by its package and the icon, such as ticket-board:goal.
 */
final readonly class ExtensionIcon
{
    public function __construct(public string $name) {}
}
