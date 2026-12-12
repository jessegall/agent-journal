<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use Tests\Support\ScanCache\NodeIndex;

/**
 * The class imports that give a class another name (use A\B\C as D), which a namespace import says more plainly.
 */
final class ImportAliasReader
{
    /**
     * Every class import of the statements whose alias is not the class's own short name.
     *
     * @param  array<Node>  $statements
     * @return list<UseItem>
     */
    public static function aliasedIn(array $statements): array
    {
        $aliased = [];

        foreach (NodeIndex::findInstanceOf($statements, Use_::class) as $use) {
            if ($use->type !== Use_::TYPE_NORMAL) {
                continue;
            }

            foreach ($use->uses as $item) {
                if (self::isAliased($item)) {
                    $aliased[] = $item;
                }
            }
        }

        return $aliased;
    }

    /**
     * Whether the import gives the class a name other than its own short name.
     */
    private static function isAliased(UseItem $item): bool
    {
        return $item->alias !== null && $item->alias->toString() !== $item->name->getLast();
    }
}
