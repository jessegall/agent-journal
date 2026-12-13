<?php

declare(strict_types=1);

namespace App\Http\Menus\Actions;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Downloads a file from an address of the journal the server gave.
 */
#[TypeScript]
final class DownloadFileMenuActionData extends MenuActionData
{
    public const string TYPENAME = 'download';

    public function __construct(public readonly string $url) {}
}
