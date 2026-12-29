<?php

declare(strict_types=1);

namespace Domain\Machines\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Secrets\StagedSeal;
use Domain\Machines\Dto\MadeMachineKeys;
use Domain\Machines\Events\MachineServiceChanged;
use Domain\Machines\Resources\MachineKeysResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Support\Carbon;
use Override;

/**
 * The keys the journal proves itself and signs with, in the one row there is. Each secret half is sealed.
 *
 * @property string $id
 * @property string $journal_key_reference
 * @property string $journal_key_digest
 * @property string $order_key_reference
 * @property string $order_key
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $revision
 * @property ClearableOption<string> $service_seen_at
 * @property ClearableOption<string> $silent_since
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('machine_keys')]
final class MachineKeys extends RootModel
{
    /**
     * The id of the one row, so a second one can never be written.
     */
    public const string ONLY_ID = '00000000000000000000000000';

    /**
     * How long the service may be silent before no machine counts as online.
     */
    private const int SILENT_MINUTES = 3;

    /**
     * @var list<string>
     */
    protected $hidden = ['journal_key_reference', 'order_key_reference', 'order_key', 'revision', 'service_seen_at', 'silent_since'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'revision' => 0,
        'service_seen_at' => Option::NONE,
        'silent_since' => Option::NONE,
    ];

    /**
     * @column service_seen_at \App\Engine\Options\ClearableOption<string>
     * @column silent_since \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'service_seen_at' => ClearableOption::class,
            'silent_since' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps the keys that were made and sealed for the journal.
     */
    public static function create(MadeMachineKeys $made): self
    {
        $keys = new self();

        $keys->fillFromData($made);

        $keys->id = self::ONLY_ID;

        $keys->save();

        return $keys;
    }

    /**
     * The keys of the journal, kept from what was staged when it has none yet.
     *
     * @param  StagedSeal<MadeMachineKeys>  $seal
     * @return self
     */
    public static function keep(StagedSeal $seal): self
    {
        return self::kept()->getOrCall(static fn (): self => self::create($seal->take()->get()));
    }

    // ----------[ Mutations ]----------

    /**
     * Counts the revision of what the connection service is told up by one.
     */
    public function raiseRevision(): void
    {
        $this->revision++;

        $this->save();
    }

    /**
     * Keeps the time of the last contact from the connection service, once a minute at most.
     */
    public function hearService(): void
    {
        $isFresh = $this->service_seen_at
            ->filter(static fn (string $time): bool => Carbon::parse($time)->greaterThan(now()->subMinute()))
            ->isDefined();

        if ($isFresh) {
            return;
        }

        $wasSilent = $this->silent_since->isDefined();

        $this->service_seen_at = now()->toIso8601String();
        $this->silent_since->clear();

        $this->save();

        if ($wasSilent) {
            $this->raise(new MachineServiceChanged());
        }
    }

    /**
     * Notes that the service went silent and says so once, while it is silent and nothing said so yet.
     */
    public function noteSilence(): void
    {
        if ($this->isServiceHeard() || $this->silent_since->isDefined()) {
            return;
        }

        $this->silent_since = now()->toIso8601String();

        $this->save();

        $this->raise(new MachineServiceChanged());
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the connection service was heard in the last minutes, so what it said of the machines still holds.
     */
    public function isServiceHeard(): bool
    {
        return $this->lastHeard()->filter(static fn (Carbon $time): bool => $time->greaterThan(
            now()->subMinutes(self::SILENT_MINUTES),
        ))->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * The keys of the journal; none until its first line.
     *
     * @return Option<self>
     */
    public static function kept(): Option
    {
        return self::query()->whereKey(self::ONLY_ID)->option();
    }

    /**
     * When the connection service was last heard; none before its first report.
     *
     * @return Option<Carbon>
     */
    public function lastHeard(): Option
    {
        return $this->service_seen_at->map(static fn (string $time): Carbon => Carbon::parse($time));
    }

    /**
     * Whom both secret halves are sealed for: these keys, which are of the journal and of no user.
     */
    public static function secretOwner(): string
    {
        return RecordReference::to(self::class, self::ONLY_ID)->toText();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): MachineKeysResource
    {
        return MachineKeysResource::from($this);
    }
}
