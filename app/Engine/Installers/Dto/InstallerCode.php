<?php

declare(strict_types=1);

namespace App\Engine\Installers\Dto;

use App\Engine\Data\JournalDto;
use SensitiveParameter;

/**
 * The one-time code in the address of a script, and whether that script opens the journal once it is done.
 */
final class InstallerCode extends JournalDto
{
    /**
     * The name of the address's question that has the script open the journal.
     */
    public const string OPENS_JOURNAL = 'opens';

    public function __construct(
        #[SensitiveParameter]
        public readonly string $code,
        public readonly bool $opensJournal = false,
    ) {}
}
