<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelWrites\Models\Accounts;

use App\Deprecated\Models\Support\Concerns\BuildsJournalQueries;
use App\Deprecated\Models\Support\Contracts\LockingModel;
use App\Deprecated\Models\Support\JournalBuilder;
use Illuminate\Database\Eloquent\Model;

/**
 * The shape of the Profiles account: a locked read and a mutation that frees its writer.
 *
 * @property string|null $live_writer_attempt_id
 *
 * @method static JournalBuilder<self> query()
 */
final class Account extends Model implements LockingModel
{
    use BuildsJournalQueries;

    public static function lockedForJournal(string $id): self
    {
        return self::locked()->whereKey($id)->firstOrFail();
    }

    public function endSignInAgain(SignInAttempt $attempt): void
    {
        $this->live_writer_attempt_id = null;
        $this->save();
    }
}
