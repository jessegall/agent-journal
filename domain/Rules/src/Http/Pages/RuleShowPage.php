<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages;

use Domain\Rules\Http\Layouts\RulesPageLayout;
use Illuminate\Http\Request;

/**
 * One rule beside the list. Opening it changes nothing.
 */
final class RuleShowPage extends RulesPageLayout
{
    protected function selectedKey(Request $request): string|null
    {
        return $this->ruleId($request);
    }

    protected function props(Request $request): array
    {
        $rule = $this->rules->findOrFail($this->ruleId($request));

        return ['target' => $rule->asResource()];
    }

    /**
     * The id of the rule in the address.
     */
    private function ruleId(Request $request): string
    {
        return (string) $request->route('rule');
    }
}
