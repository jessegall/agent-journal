<?php

declare(strict_types=1);

namespace App\Http\ChildPages\Contracts;

use App\Enums\Icon;

/**
 * A page that fills the slot of the page it extends, such as a tab of a record, each at an address of its own.
 */
interface ChildPage
{
    /**
     * The child's key among its parent's children, such as activity.
     */
    public static function key(): string;

    /**
     * The child's name where its parent lists its children, such as on a tab.
     */
    public static function label(): string;

    /**
     * The icon beside the child's name.
     */
    public static function icon(): Icon;

    /**
     * The name of the route that opens the child, given its parent's route values.
     */
    public static function route(): string;

    /**
     * Where the child stands among its parent's children, lowest first.
     */
    public static function position(): int;
}
