<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Support;

use App\Http\Pages\Profiles\Contracts\ProfileRuleSource;
use App\Profiles\ProfileKey;
use App\Sessions\Data\ProfileRule;
use App\Sessions\Data\ProfileRuleGroup;
use App\Sessions\Data\ProfileRuleGroupResult;
use Domain\Rules\Models\Rule;
use Domain\Rules\Support\ActiveRuleReader;

/**
 * The rules a profile works under: every rule that holds applies to every agent, so each profile has the one group of
 * them, empty while no rule holds.
 */
final readonly class ProfileRuleProvider implements ProfileRuleSource
{
    public const string GROUP_LABEL = 'Rules every agent works under';

    public function __construct(private ActiveRuleReader $rules) {}

    public function of(ProfileKey $profile): ProfileRuleGroupResult
    {
        $rules = array_map(self::profileRuleOf(...), $this->rules->all());

        return ProfileRuleGroupResult::read([new ProfileRuleGroup(self::GROUP_LABEL, $rules)]);
    }

    private static function profileRuleOf(Rule $rule): mixed
    {
        $resource = $rule->asResource();

        return new ProfileRule($resource->number, $resource->text);
    }
}
