<?php

declare(strict_types=1);

namespace App\Engine\Installers\Contracts;

use App\Engine\Options\Option;

/**
 * Gives the script that links a folder the owner of the installation gave to the journal.
 */
interface GivenFolderInstaller
{
    /**
     * The script that links the folder of the grant; none when the grant is of another installer or its folder is linked.
     *
     * @param  string  $grantId
     * @return Option<string>
     */
    public function scriptForGrant(string $grantId): Option;
}
