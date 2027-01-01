<?php

declare(strict_types=1);

namespace App\Http\Controllers\Records;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Models\SharedCopy;
use App\Engine\Records\Models\SharedLink;
use App\Engine\Records\RecordReference;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use App\Http\Requests\ShowShareRequest;
use App\Http\Support\SharedRecordGate;
use Illuminate\Http\JsonResponse;

/**
 * Shows the whole link of a record again to a person who may share it.
 */
final readonly class ShowShareController
{
    public function __construct(private SharedRecordGate $gate, private SecretStorage $secrets) {}

    /**
     * Answers the open link to the dialog alone: never as a page value or flash data, which a browser keeps.
     */
    public function __invoke(ShowShareRequest $request): JsonResponse
    {
        $this->gate->assertShared($request->reference());

        $link = $this->linkOf($request->reference(), $request->generation());

        return new JsonResponse(['link' => $link->getOrElse(null)]);
    }

    /**
     * The address with the key; none once the link no longer opens at that generation, or when the key is not to be had.
     *
     * @param  RecordReference  $record
     * @param  int  $generation
     * @return Option<string>
     */
    private function linkOf(RecordReference $record, int $generation): Option
    {
        foreach ($this->openLink($record, $generation) as $link) {
            foreach ($link->key_reference as $reference) {
                try {
                    $key = $this->secrets->open($reference, SharedLink::keyOwner($record, $generation));
                } catch (SecretUnreadable $unreadable) {
                    // The dialog says to replace the link; why the key is gone stays in the log.
                    report($unreadable);

                    return new None();
                }

                return $this->addressOf($record, $generation, $key);
            }
        }

        return new None();
    }

    /**
     * The address, read again after the key was opened, as the link may have ended or changed meanwhile.
     *
     * @param  RecordReference  $record
     * @param  int  $generation
     * @param  string  $key
     * @return Option<string>
     */
    private function addressOf(RecordReference $record, int $generation, #[\SensitiveParameter] string $key): Option
    {
        $digest = hash('sha256', $key);

        return $this->openLink($record, $generation)
            ->filter(static fn (SharedLink $link): bool => $link->key_digest->isSameAs(new Some($digest)))
            ->flatMap(static fn (SharedLink $link): Option => $link->copy_id)
            ->flatMap(SharedCopy::findById(...))
            ->map(static fn (SharedCopy $copy): string => "{$copy->origin}/view#{$key}");
    }

    /**
     * The link of the record while it opens at that generation.
     *
     * @param  RecordReference  $record
     * @param  int  $generation
     * @return Option<SharedLink>
     */
    private function openLink(RecordReference $record, int $generation): Option
    {
        return SharedLink::query()->forRecords($record->type, [$record->id])->open()->where('generation', $generation)
            ->whereRaw('(never_ends OR expires_at > now())')->option();
    }
}
