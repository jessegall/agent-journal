<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Policies;

use App\Mcp\CommandTool;
use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Domain\Scripts\Mcp\Tools\CreateScriptTestRunTool;
use Domain\Scripts\Mcp\Tools\DeleteScriptTool;
use Domain\Scripts\Mcp\Tools\UpdateScriptTool;
use Domain\Scripts\Policies\ScriptPolicy;
use Domain\Scripts\Tests\Support\SeedsScripts;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScriptPolicy::class)]
final class ScriptPolicyTest extends EngineTestCase
{
    use AssertsRecordOwners;
    use SeedsScripts;

    public function test_a_script_is_changed_and_tested_by_its_owners_alone(): void
    {
        $this->assertPassedDown(
            UpdateScriptTool::class,
            fn (): array => Arr::only($this->newScript(), ['script', 'name']),
        );
    }

    /**
     * @param  class-string<CommandTool>  $tool
     * @param  list<string>  $taken  the arguments the tool takes
     */
    #[TestWith([DeleteScriptTool::class, ['script']])]
    #[TestWith([CreateScriptTestRunTool::class, ['script', 'cases']])]
    public function test_every_tool_on_a_script_refuses_an_agent_that_did_not_write_it(string $tool, array $taken): void
    {
        $this->assertRefusesStrangers($tool, fn (): array => Arr::only($this->newScript(), $taken));
    }

    /**
     * A script of who acts, a case to test it on, and words for a change of it.
     *
     * @return array<string, mixed>
     */
    private function newScript(): array
    {
        return [
            'script' => $this->script()->id,
            'cases' => [$this->greetingCase()],
            'name' => 'Careful review',
        ];
    }
}
