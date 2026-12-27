<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\OpenApi;

use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Data\IntegrationDefinitionData;
use Domain\Integrations\OpenApi\SpecificationWriter;
use Domain\Integrations\Tests\Support\SeedsServices;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SpecificationWriter::class)]
final class SpecificationWriterTest extends EngineTestCase
{
    use SeedsServices;

    public function test_a_written_spec_reads_back_into_the_same_actions(): void
    {
        $definition = $this->definitionOf($this->weatherSpecification([
            'components' => ['securitySchemes' => [
                'person' => [
                    'type' => 'http',
                    'scheme' => 'basic',
                ],
                'key' => [
                    'type' => 'apiKey',
                    'in' => 'header',
                    'name' => 'X-Weather-Key',
                ],
            ]],
            'security' => [[
                'person' => [],
                'key' => [],
            ]],
            'paths' => [
                '/cities/{city}' => ['put' => [
                    'operationId' => 'changeCity',
                    'summary' => 'Change a city',
                    'description' => 'Changes what is known about a city.',
                    'parameters' => [
                        self::parameter('city', 'path', isRequired: true),
                        self::parameter('lang', 'query'),
                        self::parameter('X-Trace', 'header'),
                    ],
                    'requestBody' => [
                        'required' => true,
                        'content' => ['application/json' => ['schema' => [
                            'required' => ['city'],
                            'properties' => [
                                'city' => ['type' => 'string'],
                                'note' => [
                                    'type' => 'string',
                                    'nullable' => true,
                                ],
                                'anything' => [],
                            ],
                        ]]],
                    ],
                ]],
                '/reports' => ['post' => [
                    'operationId' => 'report',
                    'requestBody' => ['content' => ['application/x-www-form-urlencoded' => ['schema' => [
                        'properties' => ['text' => ['type' => 'string']],
                    ]]]],
                ]],
                '/levels' => ['patch' => [
                    'operationId' => 'levels',
                    'requestBody' => ['content' => ['application/json' => ['schema' => [
                        'type' => 'array',
                        'items' => ['type' => 'integer'],
                    ]]]],
                ]],
                '/status' => ['get' => ['security' => []]],
            ],
        ]));

        $written = new SpecificationWriter()->write('Weather', $definition, $definition->actions);
        $again = $this->definitionOf(json_encode($written, JSON_THROW_ON_ERROR));

        $this->assertCount(4, $again->actions);
        $this->assertTrue($again->signsInAs($definition));

        foreach ($definition->actions as $position => $action) {
            $this->assertTrue(
                $again->actions[$position]->isSameAs($action),
                "{$action->key} reads back as another action",
            );
            $this->assertSame($action->key, $again->actions[$position]->key);
            $this->assertSame($action->label, $again->actions[$position]->label);
        }
    }

    public function test_only_the_actions_that_were_asked_for_are_written(): void
    {
        $definition = $this->definitionOf($this->weatherSpecification());

        $forecast = array_values(array_filter(
            $definition->actions,
            static fn (IntegrationActionData $action): bool => $action->key === 'forecast',
        ));

        $written = new SpecificationWriter()->write('Weather', $definition, $forecast);

        $this->assertSame(['/forecast/{city}'], array_keys((array) $written['paths']));
    }

    /**
     * Everything the spec can do, as it is saved.
     */
    private function definitionOf(string $specification): IntegrationDefinitionData
    {
        return $this->weatherDraft($specification)
            ->toService('Weather', ActionChoiceData::from(['isAll' => true]))
            ->definition;
    }

    /**
     * A plain value an operation takes beside its body.
     *
     * @param  string  $name
     * @param  string  $position
     * @param  bool  $isRequired
     * @return array<string, mixed>
     */
    private static function parameter(string $name, string $position, bool $isRequired = false): array
    {
        return [
            'name' => $name,
            'in' => $position,
            'required' => $isRequired,
            'schema' => ['type' => 'string'],
        ];
    }
}
