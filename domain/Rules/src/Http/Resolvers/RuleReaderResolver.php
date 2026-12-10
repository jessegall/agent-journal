<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Resolvers;

use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Rules\Http\Requests\RuleRequest;

/**
 * The rule the address names, as the reader beside the list shows it.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class RuleReaderResolver implements PageResolver
{
    private const string STATUS = 'Status';

    public function __construct(private RuleRequest $request) {}

    /**
     * The rule's reader.
     */
    public function resolve(): RecordReaderData
    {
        $rule = $this->request->rule();

        return RecordReaderData::titled("Rule {$rule->number}")
            ->withField(self::STATUS, $rule->status->value)
            ->withBody($rule->text);
    }
}
