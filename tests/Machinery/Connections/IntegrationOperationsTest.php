<?php

declare(strict_types=1);

namespace Tests\Machinery\Connections;

use App\Connections\Exceptions\IntegrationExchangeFailed;
use App\Connections\Exceptions\IntegrationRefused;
use App\Connections\Integrations\Declarations\ActionDeclaration;
use App\Connections\Integrations\Enums\ValueType;
use App\Connections\Integrations\IntegrationRegistry;
use App\Connections\Integrations\OperationInput;
use App\Connections\Integrations\Values\JsonAnswer;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * An operation a module declares runs only with its checked inputs and answers only its typed outputs: Linear's issue
 * lookup binds its id as a GraphQL variable, refuses an input it does not declare or of the wrong type, and reads only
 * the fields its pointers name.
 */
#[TestsMachinery(OperationInput::class)]
final class IntegrationOperationsTest extends TestCase
{
    private const string ISSUE = '5a3c9b8e-2f41-4c6d-9e7a-1b2c3d4e5f60';

    public function test_the_issue_lookup_binds_its_id_as_a_variable_and_never_into_the_query(): void
    {
        $action = $this->issueLookup();

        $body = OperationInput::check($action, ['id' => self::ISSUE])->fill($action->body);

        $this->assertSame(['id' => self::ISSUE], $body['variables']);
        $this->assertStringNotContainsString(self::ISSUE, (string) $body['query']);
    }

    public function test_an_input_it_does_not_declare_or_of_the_wrong_type_is_refused(): void
    {
        $action = $this->issueLookup();

        $this->assertThrows(fn () => OperationInput::check($action, ['id' => 'not-a-uuid']), IntegrationRefused::class);
        $this->assertThrows(fn () => OperationInput::check($action, ['id' => self::ISSUE, 'query' => '{ x }']), IntegrationRefused::class);
        $this->assertThrows(fn () => OperationInput::check($action, []), IntegrationRefused::class);
    }

    public function test_an_answer_is_read_only_by_its_declared_pointers_and_types(): void
    {
        $answer = new JsonAnswer(['data' => ['issue' => ['id' => 'issue-1', 'identifier' => 'ENG-7', 'count' => 3]]]);

        $this->assertSame('ENG-7', $answer->typedAt('/data/issue/identifier', ValueType::String, 'identifier'));
        $this->assertThrows(fn () => $answer->typedAt('/data/issue/count', ValueType::String, 'count'), IntegrationExchangeFailed::class);
        $this->assertThrows(fn () => $answer->typedAt('/data/issue/title', ValueType::String, 'title'), IntegrationExchangeFailed::class);
        $this->assertSame('', $answer->textAt('/data/viewer/id'));
    }

    public function test_the_github_search_keeps_to_the_account_s_own_repositories_and_reads_its_items(): void
    {
        $search = $this->app->make(IntegrationRegistry::class)->get('github')->action('repository.search');
        $answer = new JsonAnswer(['total_count' => 1, 'items' => [['full_name' => 'octo/tools']]]);

        $body = OperationInput::check($search, ['query' => 'tools'])->fill($search->body);
        $items = $answer->items(25, 'repository.search', $search->itemsPointer);

        $this->assertSame(['tools user:@me fork:true', 1], [$body['q'], count($items)]);
        $this->assertSame('octo/tools', $items[0]->textAt('/full_name'));
    }

    private function issueLookup(): ActionDeclaration
    {
        return $this->app->make(IntegrationRegistry::class)->get('linear')->bindings->actions()['issue.lookup'];
    }
}
