<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why something of a screen is not shown; the journal words each one for the agent.
 */
enum LeftOutReason: string
{
    use ComparesSelf;

    case FromOutside = 'from_outside';
    case Address = 'address';
    case Picture = 'picture';
    case Unlisted = 'unlisted';
    case Attribute = 'attribute';
    case Script = 'script';
    case UseHref = 'use_href';
    case UseAddress = 'use_address';
    case UseSymbol = 'use_symbol';
    case FieldType = 'field_type';
    case PartContent = 'part_content';
    case PartDepth = 'part_depth';
    case PartMissing = 'part_missing';
    case StyleUnreadable = 'style_unreadable';
    case StyleProperty = 'style_property';
    case StyleFunction = 'style_function';
    case StyleAddress = 'style_address';
    case ShapeFunction = 'shape_function';
    case ShapeInSheet = 'shape_in_sheet';
    case Circle = 'circle';

    /**
     * Whether the name that was left out for this reason comes out of CSS.
     */
    public function isNamedByCss(): bool
    {
        return $this->isOneOf(
            self::Address,
            self::FromOutside,
            self::ShapeFunction,
            self::ShapeInSheet,
            self::StyleFunction,
            self::StyleProperty,
        );
    }
}
