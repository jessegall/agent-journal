<?php

declare(strict_types=1);

namespace Cargo\Ports;

use App\Engine\Data\ExtensionIcon;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('cargo_ports_add')]
final class PortsNames
{
    public function icon(): ExtensionIcon
    {
        return new ExtensionIcon('cargo:anchor');
    }
}
