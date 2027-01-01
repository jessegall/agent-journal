<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\IssueSharedLink;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Data\SharedLinkReceiptData;
use App\Engine\Records\Exceptions\SharedPageRefused;
use App\Engine\Records\Models\SharedCopy;
use App\Engine\Records\Models\SharedLink;
use App\Engine\Secrets\StagedSeal;
use App\Engine\Secrets\StagedSeals;
use App\Engine\Sharing\Jobs\EraseShareSecret;
use App\Engine\Sharing\SharedLinkReceipts;
use App\Engine\Sharing\SharedLinkUse;
use App\Engine\Sharing\SharedPublication;
use Closure;
use Generator;
use Override;

/**
 * @implements StagesData<IssueSharedLinkCommand>
 */
#[Handles(IssueSharedLinkCommand::class)]
final readonly class IssueSharedLinkHandler extends CommandHandler implements StagesData
{
    public function __construct(
        private SharedPublication $publication,
        private SharedLinkReceipts $receipts,
        private SharedLinkUse $use,
        private StagedSeals $seals,
    ) {}

    /**
     * Issues the link once, and gives the same receipt when the same person asks the same again after a lost answer.
     *
     * @param  IssueSharedLinkCommand  $command
     * @param  Actor  $actor
     * @param  StagedSeal<string>  $seal
     * @return Generator<mixed, EraseShareSecret, mixed, SharedLinkReceiptData>
     */
    public function handle(IssueSharedLinkCommand $command, Actor $actor, StagedSeal $seal): Generator
    {
        $record = $command->record;
        $issue = $command->issue;

        $inputs = $issue->inputs($actor->actorId());

        foreach ($this->receipts->again($record, $issue->operationId, $inputs) as $receipt) {
            return $receipt;
        }

        $copy = $this->publication->approvable($actor, $record, $issue->copyId, $issue->manifestHash);
        $current = SharedLink::query()->forRecords($record->type, [$record->id])->option();
        $isOpen = $current->filter(static fn (SharedLink $link): bool => $link->key_digest->isDefined())->isDefined();

        throw_if(! $isOpen && $this->use->openCount() >= SharedLinkUse::LINK_LIMIT, SharedPageRefused::tooMany());
        throw_if($this->use->holdsKeyBeside($record, $issue->keyDigest), SharedPageRefused::changed());

        $reference = $seal->take()->getOrThrow(SharedPageRefused::changed());

        $written = SharedLink::write($record, $actor, $issue, $reference, [
            'operationId' => $issue->operationId,
            'origin' => $copy->origin,
            'asksPassword' => $issue->passwordDigest->isDefined(),
        ]);

        throw_unless($written, SharedPageRefused::changed());

        $copy->approve();

        foreach ($current as $replaced) {
            foreach ($replaced->copy_id as $old) {
                SharedCopy::query()->whereKey($old)->delete();
            }

            foreach ($replaced->key_reference as $old) {
                yield new EraseShareSecret($replaced->id, $old);
            }
        }

        return $this->receipts->of(SharedLink::query()->forRecords($record->type, [$record->id])->firstOrFail()->asResource());
    }

    /**
     * The key sealed before the transaction, for the link as it is made next.
     *
     * @param  IssueSharedLinkCommand  $command
     * @return StagedSeal<string>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        return $this->seals->of($this->sealFor($command, ?));
    }

    /**
     * The reference of the sealed key.
     *
     * @param  IssueSharedLinkCommand  $command
     * @param  Closure(string, string): string  $seal
     * @return Option<string>
     */
    private function sealFor(IssueSharedLinkCommand $command, Closure $seal): Option
    {
        $owner = SharedLink::keyOwner($command->record, $command->issue->generation + 1);

        return new Some($seal($command->issue->key, $owner));
    }
}
