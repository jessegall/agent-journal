<?php

declare(strict_types=1);

namespace App\Assignments\Enums;

/**
 * Whether candidates holds every record of its type or only the records it lists, in their listed order.
 */
enum CandidatesMembersType: string
{
    case All = 'all';
    case Ordered = 'ordered';
}
