<?php

declare(strict_types=1);

namespace Tests\Support\Extensions;

/**
 * The variables of one walk over an extension, which its parts share.
 */
final class WalkRun
{
    /**
     * The variable that names the walk, so its parts share the journals they make.
     */
    public const string NAME = 'JOURNAL_WALK';

    /**
     * The variable that names the file each made journal is noted in.
     */
    public const string WORLDS_FILE = 'JOURNAL_WORLDS_FILE';
}
