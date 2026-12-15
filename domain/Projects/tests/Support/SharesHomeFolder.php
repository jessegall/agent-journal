<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

/**
 * Turns the system bridge on over a home folder that holds a project folder, as the folder picker reads it.
 */
trait SharesHomeFolder
{
    /**
     * The home folder the bridge shares, as the machine names it; it holds code/site.
     */
    private function shareHomeFolder(): string
    {
        $home = '/Users/octo';
        $mount = storage_path('framework/testing/bridge-'.uniqid());

        mkdir($mount.'/code/site', 0777, true);

        config([
            'journal.system_bridge.enabled' => true,
            'journal.system_bridge.host_folder' => $home,
            'journal.system_bridge.mount' => $mount,
        ]);

        return $home;
    }
}
