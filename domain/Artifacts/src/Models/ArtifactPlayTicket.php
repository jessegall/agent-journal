<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Artifacts\Enums\PlayTicketType;
use Domain\Artifacts\Resources\ArtifactPlayTicketResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * A one-time code that opens one address of the door once, within a minute, from the page it was made for. Only its
 * digest is kept.
 *
 * @property string $id
 * @property string $digest
 * @property string $playing_id
 * @property PlayTicketType $type
 * @property string $journal_origin
 * @property string $door_origin
 * @property Carbon $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('artifact_play_tickets')]
final class ArtifactPlayTicket extends RootModel
{
    public const int SECONDS = 60;

    private const int SECRET_LENGTH = 43;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => PlayTicketType::class,
            'expires_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new one-time code for the playing file, with a secret kept nowhere else; expired codes are deleted.
     */
    public static function issue(
        string $playingId,
        PlayTicketType $type,
        string $journalOrigin,
        string $doorOrigin,
    ): string {
        self::query()->where('expires_at', '<', CarbonImmutable::now())->delete();

        $secret = Str::random(self::SECRET_LENGTH);
        $ticket = new self();

        $ticket->playing_id = $playingId;
        $ticket->type = $type;
        $ticket->journal_origin = $journalOrigin;
        $ticket->door_origin = $doorOrigin;
        $ticket->digest = hash('sha256', $secret);
        $ticket->expires_at = Carbon::now()->addSeconds(self::SECONDS);

        $ticket->save();

        return $secret;
    }

    // ----------[ Getters ]----------

    /**
     * The journal that may show the frame of the unused code with this digest; none for any other code.
     *
     * @param  string  $digest
     * @return Option<string>
     */
    public static function journalOfFrame(string $digest): Option
    {
        $ticket = self::query()->where('digest', $digest)
            ->where('type', PlayTicketType::Frame)
            ->where('expires_at', '>', CarbonImmutable::now())
            ->first();

        return Option::fromValue($ticket?->journal_origin);
    }

    // ----------[ Mutations ]----------

    /**
     * Takes the code of the secret in one conditional write, so of two that ask at once one gets it. None when it is
     * used, expired, or sent to another address or from another page than it was made for.
     *
     * @param  string  $secret
     * @param  PlayTicketType  $type
     * @param  string  $origin
     * @param  string  $doorOrigin
     * @return Option<self>
     */
    public static function take(string $secret, PlayTicketType $type, string $origin, string $doorOrigin): Option
    {
        $digest = hash('sha256', $secret);
        $sender = $type === PlayTicketType::Page ? 'journal_origin' : 'door_origin';
        $ticket = self::query()->where('digest', $digest)->first();

        $taken = self::query()->where('digest', $digest)
            ->where('type', $type)
            ->where($sender, $origin)
            ->where('door_origin', $doorOrigin)
            ->where('expires_at', '>', CarbonImmutable::now())
            ->delete();

        if ($taken !== 1 || $ticket === null) {
            return new None();
        }

        return new Some($ticket);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ArtifactPlayTicketResource
    {
        return ArtifactPlayTicketResource::from($this);
    }
}
