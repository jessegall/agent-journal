<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages;

use App\Http\Data\ReaderFieldData;
use App\Http\Data\RecordReaderData;
use Domain\Rules\Http\Layouts\RulesPageLayout;
use Domain\Rules\Models\Rule;
use Illuminate\Http\Request;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * One rule beside the list. Opening it changes nothing.
 */
final class RuleShowPage extends RulesPageLayout
{
    private const string STATUS = 'Status';

    protected function selectedKey(Request $request): string|null
    {
        return $this->ruleId($request);
    }

    protected function reader(Request $request): Option
    {
        $rule = $this->rules->findOrFail($this->ruleId($request));
        $reader = RecordReaderData::from([
            'title' => "Rule {$rule->number}",
            'subtitle' => Optional::create(),
            'fields' => $this->fieldsOf($rule),
            'body' => $rule->text,
        ]);

        return Some::create($reader);
    }

    /**
     * The rule's short values.
     *
     * @return list<ReaderFieldData>
     */
    private function fieldsOf(Rule $rule): array
    {
        return [
            ReaderFieldData::from(['label' => self::STATUS, 'value' => $rule->status->value]),
        ];
    }

    /**
     * The id of the rule in the address.
     */
    private function ruleId(Request $request): string
    {
        return (string) $request->route('rule');
    }
}
