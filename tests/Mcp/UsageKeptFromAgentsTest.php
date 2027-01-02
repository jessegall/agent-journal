<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Mcp\IndexTool;
use App\Mcp\JournalServer;
use App\Mcp\ToolAnswerReader;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Laravel\Mcp\Server\Tool;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;

/**
 * No tool and no text for agents gives how much of an account is used, when it starts again or that it runs low.
 */
#[WalkerTest]
final class UsageKeptFromAgentsTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * What the usage of an account is called in an answer.
     */
    private const array FIELDS = ['usageLimits', 'accountLimits', 'usedPercent', 'usedUp', 'resetsAt', 'freeAt', 'weekUsage'];

    /**
     * The words a text about usage has.
     */
    private const string WORDS = '/\busage\b|\bused up\b|% used/i';

    /**
     * The one text that names usage: that an agent leaves it alone.
     */
    private const string RULE = 'domain/Core/Agents/resources/instructions/usage.md';

    public function test_no_answer_of_any_tool_has_a_field_for_usage(): void
    {
        $answers = $this->app->make(ToolAnswerReader::class);
        $found = [];
        $read = 0;

        foreach ($this->app->make(ToolIndex::class)->classes() as $class) {
            $tool = $this->app->make($class);

            foreach ($answers->schemaOf($tool) as $schema) {
                $read++;
                $names = preg_split('/\.properties\.|^properties\.|\./', implode('.', array_keys(Arr::dot($schema))));

                foreach (array_intersect(self::FIELDS, $names) as $field) {
                    $found[] = "{$tool->name()} gives {$field}";
                }
            }
        }

        $this->assertGreaterThan(100, $read);
        $this->assertSame([], $found);
    }

    public function test_no_list_and_no_overview_shows_the_usage_of_an_account(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $agent = $this->agentOn($accountId);
        $resetsAt = now()->addDays(3)->setTime(4, 37, 41)->toImmutable();
        $limit = UsageLimitData::ofReport(300, 73, $resetsAt->getTimestamp());

        $this->dispatch(new RecordUsageLimitsCommand($accountId, RecordUsageLimitsData::new([$limit])));

        $tools = array_filter(
            $this->app->make(ToolIndex::class)->classes(),
            static fn (string $class): bool => is_subclass_of($class, IndexTool::class),
        );

        $this->assertNotSame([], $tools);

        $this->asActor($agent, function () use ($tools, $resetsAt): void {
            foreach ([ReadOverviewTool::class, ...$tools] as $class) {
                JournalServer::tool($class)->assertDontSee([
                    ...self::FIELDS,
                    ':73,',
                    '73%',
                    $resetsAt->format('H:i:s'),
                    (string) $resetsAt->getTimestamp(),
                ]);
            }
        });
    }

    public function test_no_tool_describes_itself_with_usage(): void
    {
        $this->asActor($this->agentActor(), function (): void {
            $described = array_map(
                fn (string $class): string => $this->descriptionOf($this->app->make($class)),
                $this->app->make(ToolIndex::class)->classes(),
            );

            $this->assertSame([], array_values(array_filter($described, self::namesUsage(...))));
        });
    }

    public function test_only_the_rule_on_usage_names_it_in_what_agents_read(): void
    {
        $found = [];

        foreach (['', 'domain/*/', 'domain/Core/*/'] as $owner) {
            $texts = [
                ...File::glob(base_path("{$owner}lang/en/prompts.php")),
                ...File::glob(base_path("{$owner}resources/instructions/*.md")),
                ...File::glob(base_path("{$owner}resources/skills/*/*.md")),
            ];

            foreach ($texts as $path) {
                if (self::namesUsage(File::get($path))) {
                    $found[] = Str::after($path, base_path().'/');
                }
            }
        }

        $this->assertSame([self::RULE], $found);
    }

    /**
     * The name of the tool with its description and its input.
     */
    private function descriptionOf(Tool $tool): string
    {
        return json_encode($tool->toArray(), JSON_THROW_ON_ERROR);
    }

    private static function namesUsage(string $text): bool
    {
        return Str::isMatch(self::WORDS, $text);
    }
}
