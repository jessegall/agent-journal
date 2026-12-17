<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project to start a chat in: its option, and which workspaces it offers; the project folder is not offered while
 * another agent works in it, and a separate copy not for a project without Git.
 */
#[TypeScript]
final class ProjectChoiceData extends JournalData
{
    /**
     * @param  CreationOptionData  $option
     * @param  Option<string>  $startCommand  the line that starts its chat from a terminal in its folder on the user's
     *                                        machine; none for a project whose chat starts here
     * @param  bool  $isFolderOffered
     * @param  bool  $isCopyOffered
     */
    public function __construct(
        public readonly CreationOptionData $option,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $startCommand,
        public readonly bool $isFolderOffered = true,
        public readonly bool $isCopyOffered = true,
    ) {}

    /**
     * A project whose chat starts here, in the workspaces it offers.
     */
    public static function startedHere(CreationOptionData $option, bool $isFolderOffered, bool $isCopyOffered): self
    {
        return new self($option, None::create(), $isFolderOffered, $isCopyOffered);
    }

    /**
     * A project whose chat starts from a terminal in its folder on the user's machine, with the line that starts it.
     */
    public static function startedFromTerminal(CreationOptionData $option, string $startCommand): self
    {
        return new self($option, Some::create($startCommand), true, false);
    }
}
