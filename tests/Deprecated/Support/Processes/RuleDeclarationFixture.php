<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Processes;

use App\Deprecated\Shell\Data\RuleExample;
use App\Deprecated\Shell\Dtos\ProposedRule;

final class RuleDeclarationFixture
{
    public static function text(string $requestId, ProposedRule $proposed): string
    {
        $examples = array_map(fn (RuleExample $example) => $example->toArray(), $proposed->examples);

        return json_encode(['declarations' => [[
            'request_id' => $requestId,
            'evidence' => $proposed->evidence,
            'examples' => $examples,
            'rule' => $proposed->rule->toArray(),
        ]]], JSON_THROW_ON_ERROR);
    }
}
