<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class RulesRequest extends FormRequest
{
    public const string RULE_PARAMETER = 'rule';

    public function chosenRuleId(): string
    {
        return $this->string(self::RULE_PARAMETER)->toString();
    }
}
