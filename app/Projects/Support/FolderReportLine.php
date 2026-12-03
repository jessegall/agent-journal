<?php

declare(strict_types=1);

namespace App\Projects\Support;

use SensitiveParameter;

/**
 * The one line the owner runs in a terminal in the folder to add: plain sh and curl, it reports the folder's real
 * path with the one-time code. Neither the path nor the chosen folder's name is ever written into its shell source.
 */
final readonly class FolderReportLine
{
    /**
     * The line, with the sentinel that keeps a folder name's trailing newlines, so the journal can refuse them.
     */
    private const string TEMPLATE = "sh -c '%s p=\$(pwd -P && printf .) || exit 1;"
        .' p=${p%%.}; p=${p%%?}; curl --silent'
        .' --show-error --fail-with-body --max-time 20 --request POST --header "Accept: application/json"'
        .' --header "Authorization: Bearer %s"'
        .' --data-urlencode "path=$p" "%s"\'';

    public static function for(string $machineGuard, #[SensitiveParameter] string $code, string $reportAddress): string
    {
        return sprintf(self::TEMPLATE, $machineGuard, $code, $reportAddress);
    }
}
