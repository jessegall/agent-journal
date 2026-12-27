<?php

declare(strict_types=1);

namespace App\Engine\Installers\Contracts;

use App\Engine\Installers\Dto\InstallerCode;
use App\Engine\Options\Option;

/**
 * Gives the scripts that one short line installs on a machine of a user.
 */
interface Installer
{
    /**
     * The script the code stands for; none when the code is of another installer or no longer open.
     *
     * @param  InstallerCode  $code
     * @return Option<string>
     */
    public function scriptFor(InstallerCode $code): Option;
}
