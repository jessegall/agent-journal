<?php

declare(strict_types=1);

namespace App\Http\Menus\Actions;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A menu item that chooses the colour scheme the browser keeps: light, dark or the system's own.
 */
#[TypeScript]
final class AppearanceMenuActionData extends MenuActionData
{
    /**
     * The typename.
     */
    public const string TYPENAME = 'appearance';

    public function __construct(public readonly string $scheme) {}
}
