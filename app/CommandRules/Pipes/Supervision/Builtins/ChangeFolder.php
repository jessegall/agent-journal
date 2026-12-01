<?php

declare(strict_types=1);

namespace App\CommandRules\Pipes\Supervision\Builtins;

use App\Attributes\Rules\OutsideThePlaces;
use App\Bus\Contracts\Pipe;
use App\CommandRules\Execution\BuiltinCall;
use App\CommandRules\Execution\BuiltinEnded;
use App\Files\Enums\PlaceExemption;
use App\Processes\Enums\ExitStatus;
use App\Processes\Execution\ContainerFolders;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * cd: moves the run into one folder, or home without one; a folder that is not there fails and moves nothing.
 */
final readonly class ChangeFolder implements Pipe
{
    public function __construct(private ContainerFolders $containers) {}

    public function handle(BuiltinCall $call): BuiltinEnded
    {
        $context = $call->context();
        $target = $call->arguments[0] ?? ($context->environment['HOME'] ?? $context->workingFolder);
        $folder = $this->folderOf($target, $context->workingFolder);

        if ($folder->isEmpty()) {
            return $call->ended(ExitStatus::Failure->status(), $context, '', "cd: {$target}: No such file or directory\n");
        }

        return $call->ended(ExitStatus::Success->status(), $context->withWorkingFolder($folder->get()));
    }

    /**
     * The real folder the target names, where the line's commands run: in its session's container, when it has one.
     *
     * @return Option<string>
     */
    #[OutsideThePlaces(PlaceExemption::CommandFileSystem)]
    private function folderOf(string $target, string $workingFolder): Option
    {
        if ($this->containers->isContained()) {
            return $this->containers->folderOf($target, $workingFolder);
        }

        $folder = realpath(str_starts_with($target, '/') ? $target : rtrim($workingFolder, '/').'/'.$target);

        if ($folder !== false && is_dir($folder)) {
            return Some::create($folder);
        }

        return None::create();
    }
}
