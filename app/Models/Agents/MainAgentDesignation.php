<?php

declare(strict_types=1);

namespace App\Models\Agents;

use App\Agents\Exceptions\MainAgentMissing;
use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $agent_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Agent $agent
 *
 * @mixin \Eloquent
 */
final class MainAgentDesignation extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    // ----------[ Constructors ]----------

    /**
     * Designates the agent as the installation's main agent.
     */
    public static function create(Agent $agent): self
    {
        $mainAgentDesignation = new self();
        $mainAgentDesignation->agent_id = $agent->id;
        $mainAgentDesignation->save();

        return $mainAgentDesignation;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    // ----------[ Queries ]----------

    /**
     * @throws MainAgentMissing
     */
    public static function resolveDesignatedAgent(): Agent
    {
        $designation = self::query()->with('agent')->firstOr(MainAgentMissing::throwing()->forInstallation());

        return $designation->agent;
    }

    /**
     * @return Option<string>
     */
    public static function resolveDesignatedAgentId(): Option
    {
        $agentId = self::query()->value('agent_id');

        return Option::fromValue($agentId);
    }

    public static function resolveDesignatedProfileKey(): string|null
    {
        return self::query()->with('agent')->first()?->agent->profile_key;
    }

    public static function isDesignated(): bool
    {
        return self::query()->exists();
    }
}
