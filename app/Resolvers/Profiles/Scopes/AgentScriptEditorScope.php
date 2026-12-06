<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles\Scopes;

use App\Actors\ActorReference;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\ScriptEditorBinding;
use App\Profiles\ProfileKey;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\RefusingScope;
use Exception;
use Illuminate\Database\Eloquent\Model;

/**
 * The current binding of an agent's script editor to a profile; an agent with none bound is refused.
 *
 * @implements RefusingScope<ScriptEditorBinding>
 */
final readonly class AgentScriptEditorScope implements RefusingScope
{
    public function __construct(private ProfileKey $profile, private ActorReference $agent) {}

    public function accepts(Model $model): bool
    {
        return $model instanceof ScriptEditorBinding;
    }

    /**
     * @param  JournalBuilder<ScriptEditorBinding>  $query
     */
    public function apply(JournalBuilder $query): void
    {
        $query->current()->forProfile($this->profile)->ofAgent($this->agent->id);
    }

    public function missing(): Exception
    {
        return ProfileDraftRefused::scriptEditorNotBound();
    }
}
