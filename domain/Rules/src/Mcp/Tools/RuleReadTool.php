<?php

declare(strict_types=1);

namespace Domain\Rules\Mcp\Tools;

use App\Mcp\Contracts\ContinuationCodec as ContinuationCodecContract;
use App\Mcp\Contracts\TextFieldPager as TextFieldPagerContract;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\McpReadContinuation;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalReadTool;
use App\Support\Reads\Data\ReadRequest;
use Domain\Rules\Resolvers\RuleResolver;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * @deprecated
 */
#[IsReadOnly]
#[Name(RuleReadTool::NAME)]
#[Description('Read one rule, including a proposal’s reason and what it would replace.')]
final class RuleReadTool extends JournalReadTool
{
    public const string NAME = 'rules_read';

    public const string ID_ARGUMENT = 'rule_id';

    public function __construct(
        private readonly ContinuationCodecContract $continuations,
        private readonly TextFieldPagerContract $fields,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'rule_id' => $this->recordIdArgument($schema),
            'continuation' => $schema->string(),
        ];
    }

    public function readRequest(ToolArgumentSet $arguments): ReadRequest
    {
        return $this->recordReadRequest($arguments, self::ID_ARGUMENT);
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        $ruleId = $arguments->ulid('rule_id');
        $rule = RuleResolver::one($ruleId)->resolve()->details;

        $text = array_filter(['text' => $rule->text, 'reason' => $rule->reason], is_string(...));

        $card = [
            'rule_id' => $rule->id,
            'number' => $rule->number,
            'state' => $rule->status->value,
            'proposer' => $rule->proposerType === null ? null : [
                'type' => $rule->proposerType,
                'id' => $rule->proposerId,
            ],
            'replaces_rule_number' => $rule->replacesRuleNumber,
        ];

        $cursor = $arguments->continuation();

        if ($cursor !== null) {
            $position = $this->continuations->open($cursor, $this->name(), $rule->id);

            return $this->fields->page($card, $text, $position, 'rule_id');
        }

        if (self::fitsSingleReply($text)) {
            return ToolResult::succeeded([...$card, ...$text]);
        }

        $position = $this->fields->start(new McpReadContinuation($this->name(), $rule->id, [], 1), $text);

        return $this->fields->page($card, $text, $position, 'rule_id');
    }

    /** @param array<string, string> $text */
    private static function fitsSingleReply(array $text): bool
    {
        return strlen(json_encode($text, JSON_THROW_ON_ERROR)) <= 4000;
    }
}
