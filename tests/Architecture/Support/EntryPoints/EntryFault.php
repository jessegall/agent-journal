<?php

declare(strict_types=1);

namespace Tests\Architecture\Support\EntryPoints;

/**
 * What is wrong between an entry point and its tests.
 */
enum EntryFault
{
    case Untested;
    case WithoutAttribute;
    case Misplaced;
    case NamedTwice;
    case OfNoType;
    case NamesNoEngine;
    case NamesMissingClass;
    case NamesEntry;
}
