<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Data;

use Domain\Integrations\Data\IntegrationActionData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IntegrationActionData::class)]
final class IntegrationActionDataTest extends EngineTestCase
{
    public function test_an_action_read_back_from_a_jsonb_column_with_its_keys_reordered_is_still_the_same_action(): void
    {
        $fresh = IntegrationActionData::from(self::actionWithSchema([
            'type' => 'object',
            'properties' => ['query' => ['type' => 'string', 'description' => 'What to find']],
        ]));
        $stored = IntegrationActionData::from(self::actionWithSchema([
            'properties' => ['query' => ['description' => 'What to find', 'type' => 'string']],
            'type' => 'object',
        ]));

        $this->assertTrue($stored->isSameAs($fresh));
    }

    public function test_an_action_whose_schema_changed_is_not_the_same_action(): void
    {
        $fresh = IntegrationActionData::from(self::actionWithSchema(['type' => 'string']));
        $changed = IntegrationActionData::from(self::actionWithSchema(['type' => 'integer']));

        $this->assertFalse($changed->isSameAs($fresh));
    }

    /**
     * An action of a remote tool that takes one field of the schema.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    private static function actionWithSchema(array $schema): array
    {
        return [
            'key' => 'search_threads',
            'label' => 'Search threads',
            'method' => 'TOOL',
            'target' => 'search_threads',
            'format' => 'json',
            'isRead' => true,
            'fields' => [[
                'name' => 'filter',
                'position' => 'body',
                'sentName' => 'filter',
                'isRequired' => true,
                'schema' => $schema,
            ]],
        ];
    }
}
