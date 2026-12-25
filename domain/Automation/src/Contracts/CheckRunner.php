<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\CreationOptionData;
use Domain\Automation\Data\CheckResultData;

/**
 * A domain that can run check commands in the folders it owns.
 */
interface CheckRunner
{
    /**
     * Whether this provider owns the type of target.
     */
    public function serves(RecordReference $target): bool;

    /**
     * Whether the actor can run a command in this folder.
     */
    public function allows(Actor $actor, RecordReference $target): bool;

    /**
     * The name of the target, such as that of a project or an agent; none when it is gone.
     *
     * @param  RecordReference  $target
     * @return Option<string>
     */
    public function nameOf(RecordReference $target): Option;

    /**
     * Available targets, the home record's own folder first when it has one.
     *
     * @param  Actor  $actor
     * @param  RecordReference  $home
     * @return list<CreationOptionData>
     */
    public function choices(Actor $actor, RecordReference $home): array;

    /**
     * The one of these that belongs to the home record itself, such as the project of a chat; none when it has none.
     *
     * @param  Actor  $actor
     * @param  RecordReference  $home
     * @return Option<CreationOptionData>
     */
    public function ownChoice(Actor $actor, RecordReference $home): Option;

    /**
     * The result of running the command, or whether the folder must be waited for.
     */
    public function run(Actor $actor, RecordReference $target, string $command): CheckResultData;
}
