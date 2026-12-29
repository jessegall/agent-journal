<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * Why something of a screen is not shown; the journal words each one for the agent.
 */
enum LeftOutReason: string
{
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
}
