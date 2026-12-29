<?php

declare(strict_types=1);

namespace Domain\Artifacts\Enums;

/**
 * Why a design system counts: it was named, or chosen for the project or the journal.
 */
enum SystemSource: string
{
    case Named = 'named';
    case Project = 'project';
    case Journal = 'journal';
}
