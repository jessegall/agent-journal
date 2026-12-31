<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * What a domain offers to another domain and to an extension, by the path of a class inside the domain.
 */
final class OfferedSurface
{
    /**
     * The reads of another domain's form request a domain may make: what its address says, without a query.
     */
    public const array ADDRESS_READS = ['recordId', 'place', 'runSubject'];

    /**
     * The path of a menu, whose key and reference are its address.
     */
    public const string MENU = 'Http\\Menus\\';

    /**
     * What a domain offers: its root classes, events, contracts with the traits that fill them, the values its API takes
     * and gives back, the layouts and requests a child page extends, its script words, and its models as a type.
     */
    private const string OFFERED = '/^(?:\w+|(?:\w+\\\\)?(?:Events|Contracts|Concerns|Data|Dto|Resources|Enums|Exceptions|Models|Attributes)\\\\.+|Http\\\\(?:Layouts|Requests|Dialogs)\\\\.+)$/';

    /**
     * What a menu, a form or a policy of another domain may name as an address: a command, a menu or a tool.
     */
    private const string ADDRESSED = '/^(?:Commands|Http\\\\Menus|Mcp\\\\Tools)\\\\/';

    /**
     * Whether another domain may use the class at this path.
     */
    public static function isOffered(string $path): bool
    {
        return preg_match(self::OFFERED, $path) === 1;
    }

    /**
     * Whether another domain may name the class at this path as an address.
     */
    public static function isAddressed(string $path): bool
    {
        return preg_match(self::ADDRESSED, $path) === 1;
    }
}
