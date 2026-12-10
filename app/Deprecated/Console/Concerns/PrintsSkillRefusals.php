<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Concerns;

use App\Deprecated\Bus\ConsoleOwner;
use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Skills\Exceptions\ContentMissing;
use App\Deprecated\Skills\Exceptions\ContentTooLarge;
use App\Deprecated\Skills\Exceptions\MarkdownInvalid;
use App\Deprecated\Skills\Exceptions\SkillConditionInvalid;
use App\Deprecated\Skills\Exceptions\SkillDeclarationInvalid;
use App\Deprecated\Skills\Exceptions\SkillKeyInvalid;
use App\Deprecated\Skills\Exceptions\SkillMissing;
use App\Deprecated\Support\Exceptions\SkillPreviewRefused;
use App\Deprecated\Support\Exceptions\UserActorRequired;
use Closure;
use Illuminate\Console\Command;

/**
 * Runs a skill console write and prints the safe reason of a refusal instead of a trace.
 *
 * @mixin Command
 *
 * @deprecated
 */
trait PrintsSkillRefusals
{
    /**
     * @param  Closure(): list<string>  $work  the lines to print when it succeeds
     */
    private function printRefusals(ConsoleOwner $owner, Closure $work): int
    {
        try {
            foreach ($owner->within($work) as $line) {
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
