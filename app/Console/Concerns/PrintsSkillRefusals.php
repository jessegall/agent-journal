<?php

declare(strict_types=1);

namespace App\Console\Concerns;

use App\Bus\Contracts\CommandRefusal;
use App\Skills\Exceptions\ContentMissing;
use App\Skills\Exceptions\ContentTooLarge;
use App\Skills\Exceptions\MarkdownInvalid;
use App\Skills\Exceptions\SkillConditionInvalid;
use App\Skills\Exceptions\SkillDeclarationInvalid;
use App\Skills\Exceptions\SkillKeyInvalid;
use App\Skills\Exceptions\SkillMissing;
use App\Skills\SkillAuthoringService;
use App\Support\Exceptions\SkillPreviewRefused;
use App\Support\Exceptions\UserActorRequired;
use Closure;
use Illuminate\Console\Command;

/**
 * Runs a skill console write and prints the safe reason of a refusal instead of a trace.
 *
 * @mixin Command
 */
trait PrintsSkillRefusals
{
    /**
     * @param  Closure(): list<string>  $work  the lines to print when it succeeds
     */
    private function printRefusals(SkillAuthoringService $console, Closure $work): int
    {
        try {
            foreach ($console->within($work) as $line) {
                $this->line($line);
            }
        } catch (
            CommandRefusal
            |SkillConditionInvalid
            |SkillDeclarationInvalid
            |SkillKeyInvalid
            |SkillMissing
            |SkillPreviewRefused
            |UserActorRequired
            |MarkdownInvalid
            |ContentMissing
            |ContentTooLarge $refusal
        ) {
            $this->error($refusal->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
