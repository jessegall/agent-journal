<?php

declare(strict_types=1);

namespace Domain\Demos\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Demos\Resources\DemoTicketResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;
use SensitiveParameter;

/**
 * A one-time code that opens one run of a demo once, within a minute, for one session, from one page to one address. Only
 * its digest is kept.
 *
 * @property string $id
 * @property string $digest
 * @property string $demo_id
 * @property int $run_number
 * @property string $actor_id
 * @property string $session_id
 * @property string $journal_origin
 * @property string $door_origin
 * @property CarbonImmutable $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('demo_tickets')]
final class DemoTicket extends RootModel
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
            'session_id' => 'encrypted',
            'expires_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new one-time code, with a secret kept nowhere else; expired codes are deleted.
     */
    public static function issue(
        string $demoId,
        int $runNumber,
        string $actorId,
        #[SensitiveParameter] string $sessionId,
        string $journalOrigin,
        string $doorOrigin,
    ): string {
        self::query()->where('expires_at', '<', CarbonImmutable::now())->delete();

        $secret = Str::random(self::SECRET_LENGTH);
        $ticket = new self();

        $ticket->demo_id = $demoId;
        $ticket->run_number = $runNumber;
        $ticket->actor_id = $actorId;
        $ticket->session_id = $sessionId;
        $ticket->journal_origin = $journalOrigin;
        $ticket->door_origin = $doorOrigin;
        $ticket->digest = hash('sha256', $secret);
        $ticket->expires_at = CarbonImmutable::now()->addSeconds(self::SECONDS);

        $ticket->save();

        return $secret;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes the code in one conditional write, so of two that ask at once one gets it. None when it is used, expired,
     * or sent from another page or to another address than it was made for.
     *
     * @param  string  $secret
     * @param  string  $journalOrigin
     * @param  string  $doorOrigin
     * @return Option<self>
     */
    public static function take(
        #[SensitiveParameter] string $secret,
        string $journalOrigin,
        string $doorOrigin,
    ): Option {
        $digest = hash('sha256', $secret);
        $ticket = self::query()->where('digest', $digest)->first();

        $taken = self::query()->where('digest', $digest)
            ->where('journal_origin', $journalOrigin)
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
    public function asResource(): DemoTicketResource
    {
        return DemoTicketResource::from($this);
    }
}
