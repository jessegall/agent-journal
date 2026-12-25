<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Records\Commands\HandOverRecord\HandOverRecordCommand;
use App\Engine\Records\Commands\HandOverRecordsOf\HandOverRecordsOfCommand;
use App\Engine\Records\Commands\RecordShareCommand;
use App\Engine\Records\Commands\ShareRecordWithOnly\ShareRecordWithOnlyCommand;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use App\Http\Contracts\PageCommandGuard;
use App\Models\User;
use Override;

/**
 * Lets a user share a record or hand it over when the user sees it, and hand over what an agent left.
 */
final readonly class RecordSharePageGuard implements PageCommandGuard
{
    public function __construct(private RecordTypeRegistry $records) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function guards(string $command): bool
    {
        return Reflector::matchesType($command, RecordShareCommand::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allows(Command $command, Actor $user): bool
    {
        return match (true) {
            $command instanceof ShareRecordWithOnlyCommand,
            $command instanceof HandOverRecordCommand => $this->isShown($command->record),
            $command instanceof HandOverRecordsOfCommand => $this->isLeftByAgent($command, $user),
            default => true,
        };
    }

    /**
     * Whether a user hands over what is no user's, as each user hands over its own records one by one.
     */
    private function isLeftByAgent(HandOverRecordsOfCommand $command, Actor $user): bool
    {
        $userIds = User::query()->whereKey([$user->actorId(), $command->owner])->pluck('id')->all();

        return $userIds === [$user->actorId()] && $command->owner !== $user->actorId();
    }

    /**
     * Whether the user sees the record.
     */
    private function isShown(string $record): bool
    {
        return RecordReference::findInText($record)
            ->flatMap($this->records->findShownRecord(...))
            ->isDefined();
    }
}
