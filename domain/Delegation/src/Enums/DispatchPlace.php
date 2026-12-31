<?php

declare(strict_types=1);

namespace Domain\Delegation\Enums;

/**
 * Where a dispatched agent starts.
 */
enum DispatchPlace: string
{
    case WhereParentWorks = 'where_parent_works';
    case Docker = 'docker';
}
