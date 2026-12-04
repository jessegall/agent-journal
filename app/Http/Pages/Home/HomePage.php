<?php

declare(strict_types=1);

namespace App\Http\Pages\Home;

use App\Http\Pages\PageObject;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Home page when no first page of its own is chosen: it holds nothing of its own beyond its tab title.
 */
#[TypeScript]
final class HomePage extends PageObject
{
    public const string COMPONENT = 'home/Index';

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return 'Home';
    }
}
