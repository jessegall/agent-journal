<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project to start in: its option, and which workspaces it offers; the project folder is not offered while another
 * agent works in it, and a separate copy not for a project without Git.
 */
#[TypeScript]
final class ProjectChoiceData extends JournalData
{
    /**
     * @param  CreationOptionData  $option
     * @param  Option<string>  $startCommand  the line that starts the work from a terminal in its folder on the user's
     *                                        machine; none for a project it starts in here
     * @param  bool  $isFolderOffered
     * @param  bool  $isCopyOffered
     */
    public function __construct(
        public readonly CreationOptionData $option,
        public readonly Option $startCommand,
        public readonly bool $isFolderOffered = true,
        public readonly bool $isCopyOffered = true,
    ) {}

    /**
     * A project the work starts in here, in the workspaces it offers.
     */
    public static function withWorkspaces(CreationOptionData $option, bool $isFolderOffered, bool $isCopyOffered): self
    {
        return new self($option, None::create(), $isFolderOffered, $isCopyOffered);
    }

    /**
     * A project the work starts in from a terminal in its folder on the user's machine, with the line that starts it.
     */
    public static function withStartCommand(CreationOptionData $option, string $startCommand): self
    {
        return new self($option, Some::create($startCommand), true, false);
    }

    /**
     * Whether the work starts in the project, rather than at the page the choice opens.
     */
    public function isProject(): bool
    {
        return $this->option->href->isEmpty();
    }
}
