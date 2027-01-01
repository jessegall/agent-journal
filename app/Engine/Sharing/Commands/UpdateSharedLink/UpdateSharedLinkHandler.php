<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\UpdateSharedLink;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Data\SharedLinkReceiptData;
use App\Engine\Records\Exceptions\SharedPageRefused;
use App\Engine\Records\Models\SharedCopy;
use App\Engine\Records\Models\SharedLink;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use App\Engine\Secrets\StagedSeal;
use App\Engine\Secrets\StagedSeals;
use App\Engine\Sharing\Dto\SealedKey;
use App\Engine\Sharing\Jobs\EraseShareSecret;
use App\Engine\Sharing\SharedLinkReceipts;
use App\Engine\Sharing\SharedPublication;
use Closure;
use Generator;
use Override;

/**
 * @implements StagesData<UpdateSharedLinkCommand>
 */
#[Handles(UpdateSharedLinkCommand::class)]
final readonly class UpdateSharedLinkHandler extends CommandHandler implements StagesData
{
    public function __construct(
        private SharedPublication $publication,
        private SharedLinkReceipts $receipts,
        private StagedSeals $seals,
        private SecretStorage $secrets,
    ) {}

    /**
     * Swaps the page and the seal together, and leaves the issuer, the key, the password and the end as they are.
     *
     * @param  UpdateSharedLinkCommand  $command
     * @param  Actor  $actor
     * @param  StagedSeal<SealedKey>  $seal
     * @return Generator<mixed, EraseShareSecret, mixed, SharedLinkReceiptData>
     */
    public function handle(UpdateSharedLinkCommand $command, Actor $actor, StagedSeal $seal): Generator
    {
        $record = $command->record;
        $update = $command->update;

        $inputs = $update->inputs($actor->actorId());

        foreach ($this->receipts->again($record, $update->operationId, $inputs) as $receipt) {
            return $receipt;
        }

        $copy = $this->publication->approvable($actor, $record, $update->copyId, $update->manifestHash);

        $link = SharedLink::query()->forRecords($record->type, [$record->id])->open()
            ->where('generation', $update->generation)->option()->getOrThrow(SharedPageRefused::changed());

        $sealed = $seal->take()->getOrThrow(SharedPageRefused::keyLost());

        throw_unless(
            $link->key_reference->isSameAs(new Some($sealed->from)),
            SharedPageRefused::changed(),
        );

        $swapped = SharedLink::swap($record, $actor, $update, $sealed->reference, [
            'operationId' => $update->operationId,
            'origin' => $copy->origin,
            'asksPassword' => $link->password_digest->isDefined(),
        ]);

        throw_unless($swapped, SharedPageRefused::changed());

        $copy->approve();

        foreach ($link->copy_id as $old) {
            SharedCopy::query()->whereKey($old)->delete();
        }

        yield new EraseShareSecret($link->id, $sealed->from);

        return $this->receipts->of(SharedLink::query()->forRecords($record->type, [$record->id])->firstOrFail()->asResource());
    }

    /**
     * The key of the link, opened and sealed again for the next generation before the transaction.
     *
     * @param  UpdateSharedLinkCommand  $command
     * @return StagedSeal<SealedKey>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        return $this->seals->of($this->resealFor($command, ?));
    }

    /**
     * None when the link is not open at that generation, or its key was not kept.
     *
     * @param  UpdateSharedLinkCommand  $command
     * @param  Closure(string, string): string  $seal
     * @return Option<SealedKey>
     */
    private function resealFor(UpdateSharedLinkCommand $command, Closure $seal): Option
    {
        $record = $command->record;
        $generation = $command->update->generation;

        $link = SharedLink::query()->forRecords($record->type, [$record->id])->open()
            ->where('generation', $generation)->option();

        foreach ($link as $shown) {
            foreach ($shown->key_reference as $reference) {
                try {
                    $key = $this->secrets->open($reference, SharedLink::keyOwner($record, $generation));
                } catch (SecretUnreadable $unreadable) {
                    // The press is refused with what to do instead; why the key is gone stays in the log.
                    report($unreadable);

                    return new None();
                }

                return new Some(new SealedKey($seal($key, SharedLink::keyOwner($record, $generation + 1)), $reference));
            }
        }

        return new None();
    }
}
