<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Dto;

use App\Casts\OptionCast;
use App\Engine\Data\JournalDto;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * The instruction files a program reads at a project's root, in order of precedence, how it imports one file into
 * another and how deep, and how many bytes it reads; none when it reads them whole.
 */
final class InstructionFileFormat extends JournalDto
{
    /**
     * @param  list<string>  $files
     * @param  bool  $readsEveryFile
     * @param  Option<string>  $importPrefix
     * @param  int  $importDepth
     * @param  Option<int>  $maxBytes
     * @param  list<string>  $privateFiles  the names of the program's files of one person, which no import may reach
     */
    public function __construct(
        public readonly array $files,
        public readonly bool $readsEveryFile,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $importPrefix,
        public readonly int $importDepth,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $maxBytes,
        public readonly array $privateFiles,
    ) {}
}
