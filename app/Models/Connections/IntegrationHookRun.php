<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Connections\Integrations\Enums\HookRunStatus;
use App\Events\Connections\IntegrationHookRunRecorded;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Support\Str;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * One run of a module's hook for one account fact, kept by a key of the hook, the account and its generation, so a
 * fact delivered twice runs the hook once.
 *
 * @property string $id
 * @property string $run_key
 * @property string $module
 * @property string $script
 * @property string $account_id
 * @property HookRunStatus $status
 * @property string|null $reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('integration_hook_runs')]
final class IntegrationHookRun extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    private const int REASON_LIMIT = 500;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => HookRunStatus::class];
    }

    // ----------[ Constructors ]----------

    /**
     * Claims the run of the hook for the key once; a second claim of the same key answers none and runs nothing.
     *
     * @return Option<self>
     */
    public static function create(string $runKey, string $module, string $script, string $accountId): Option
    {
        $run = new self();
        $run->setAttribute($run->getKeyName(), $run->newUniqueId());
        $run->run_key = $runKey;
        $run->module = $module;
        $run->script = $script;
        $run->account_id = $accountId;
        $run->status = HookRunStatus::Claimed;

        if (! $run->insertIfAbsent()) {
            return None::create();
        }

        $run->raise(new IntegrationHookRunRecorded($run->id, $accountId, HookRunStatus::Claimed));

        return new Some($run);
    }

    // ----------[ Mutations ]----------

    /**
     * The hook's run was sent to the journal's host.
     */
    public function markSent(): void
    {
        $this->status = HookRunStatus::Sent;
        $this->saveAndAssert();
        $this->raise(new IntegrationHookRunRecorded($this->id, $this->account_id, HookRunStatus::Sent));
    }

    /**
     * The hook could not run: the run is kept as refused with its reason.
     */
    public function refuse(string $reason): void
    {
        $this->status = HookRunStatus::Refused;
        $this->reason = Str::limit($reason, self::REASON_LIMIT - 3);
        $this->saveAndAssert();
        $this->raise(new IntegrationHookRunRecorded($this->id, $this->account_id, HookRunStatus::Refused));
    }
}
