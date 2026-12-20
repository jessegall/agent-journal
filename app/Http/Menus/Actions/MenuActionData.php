<?php

declare(strict_types=1);

namespace App\Http\Menus\Actions;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a menu item does, named by its type so the page runs it the right way.
 */
#[TypeScript]
abstract class MenuActionData extends JournalData
{
    /**
     * The name of the kind of action, such as page or copy-text: the TYPENAME every action declares.
     */
    #[Computed]
    public string $type {
        get => self::typenameOf(static::class);
    }

    /**
     * The TYPENAME the action's class declares.
     */
    private static function typenameOf(string $class): string
    {
        /**
         * @var string $typename
         */
        $typename = constant("{$class}::TYPENAME");

        return $typename;
    }
}
