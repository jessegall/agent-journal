<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Closure;
use Domain\Automation\Contracts\CheckRunner;
use Domain\Automation\Data\CheckResultData;
use Override;
use Tests\Fixtures\DockCards\Bookmark;

/**
 * Runs the checks at the desk of a test: each gives what the test says it does, and passes when the test says nothing.
 */
final readonly class DeskCheckRunner implements CheckRunner
{
    /**
     * The id of the desk everybody may work at.
     */
    public const string SHARED_DESK = '01jzzzzzzzzzzzzzzzzzzzzzzz';

    /**
     * @param  Closure(): CheckResultData|null  $work
     */
    public function __construct(private Closure|null $work = null) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function serves(RecordReference $target): bool
    {
        return $target->isOf(Bookmark::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allows(Actor $actor, RecordReference $target): bool
    {
        return in_array($target->id, [$actor->actorId(), self::SHARED_DESK], true);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nameOf(RecordReference $target): Option
    {
        return new Some('Desk');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(Actor $actor, RecordReference $home): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ownChoice(Actor $actor, RecordReference $home): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(Actor $actor, RecordReference $target, string $command): CheckResultData
    {
        if ($this->work instanceof Closure) {
            return ($this->work)();
        }

        return CheckResultData::exited(0, '');
    }
}
