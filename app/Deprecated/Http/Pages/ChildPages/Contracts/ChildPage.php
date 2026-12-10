<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ChildPages\Contracts;

use Spatie\LaravelData\Optional;

/**
 * A page that fills the slot of the page it extends, such as a tab of an agent's page or an agent's terminal in a panel.
 *
 * @deprecated
 */
interface ChildPage
{
    /**
     * The child's key among its parent's children, such as sessions.
     */
    public static function key(): string;

    /**
     * The child's name where its parent lists its children, such as on a tab.
     */
    public static function label(): string;

    /**
     * The name of the route that opens the child, given its parent's route values.
     */
    public static function route(): string;

    /**
     * Where the child stands among its parent's children, lowest first.
     */
    public static function position(): int;

    /**
     * How many records the child holds for the record its parent page is about, such as a tab's count; left out for a
     * child that does not count.
     */
    public static function countFor(string $targetId): int|Optional;
}
