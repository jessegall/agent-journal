<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\OpenApi;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Integrations\Data\ReadActionData;
use Domain\Integrations\Data\ServiceReadingData;
use Domain\Integrations\Enums\ActionPosition;
use Domain\Integrations\Exceptions\ActionUnavailable;
use Domain\Integrations\Exceptions\SpecificationRefused;
use Domain\Integrations\OpenApi\OpenApiReader;
use Domain\Integrations\Tests\Support\SeedsServices;
use Symfony\Component\Yaml\Yaml;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenApiReader::class)]
final class OpenApiReaderTest extends EngineTestCase
{
    use SeedsServices;

    public function test_a_specification_becomes_a_service_with_its_address_its_sign_in_and_each_action_with_its_fields(): void
    {
        $reading = $this->read($this->weatherSpecification());
        $forecast = $this->actionOf($reading, 'forecast');

        $this->assertSame('Weather', $reading->name);
        $this->assertSame(self::WEATHER_URL, $reading->destination);
        $this->assertCount(1, $reading->signIns);
        $this->assertTrue($forecast->action->get()->isRead);
        $this->assertFalse($this->actionOf($reading, 'createAlert')->action->get()->isRead);

        $positions = array_column($forecast->action->get()->fields, 'position', 'name');

        $this->assertSame([
            'city' => ActionPosition::Path,
            'days' => ActionPosition::Query,
        ], $positions);
    }

    public function test_the_same_specification_as_yaml_reads_the_same(): void
    {
        $json = $this->weatherSpecification();
        $yaml = Yaml::dump(json_decode($json, true, flags: JSON_THROW_ON_ERROR), 12);

        $this->assertEquals($this->read($json)->toArray(), $this->read($yaml)->toArray());
    }

    public function test_an_action_that_takes_a_file_stays_listed_with_why_it_cannot_be_done(): void
    {
        $upload = $this->actionOf($this->read($this->weatherSpecification()), 'upload');

        $this->assertTrue($upload->action->isEmpty());
        $this->assertSame(ActionUnavailable::body()->getMessage(), $upload->reason->get());
    }

    public function test_an_older_specification_names_its_address_by_host_and_path(): void
    {
        $reading = $this->read(json_encode([
            'swagger' => '2.0',
            'info' => ['title' => 'Old weather'],
            'host' => 'api.weather.example',
            'basePath' => '/v1',
            'paths' => ['/now' => ['get' => ['operationId' => 'now']]],
        ], JSON_THROW_ON_ERROR));

        $this->assertSame(self::WEATHER_URL, $reading->destination);
        $this->assertTrue($this->actionOf($reading, 'now')->isPublic);
    }

    public function test_an_action_at_another_address_or_with_an_unknown_sign_in_cannot_be_done(): void
    {
        $reading = $this->read($this->weatherSpecification(['paths' => [
            '/elsewhere' => ['get' => [
                'operationId' => 'elsewhere',
                'servers' => [['url' => 'https://other.example']],
            ]],
            '/signed' => ['get' => [
                'operationId' => 'signed',
                'security' => [['missing' => []]],
            ]],
            '/../secrets' => ['get' => ['operationId' => 'climbing']],
        ]]));

        foreach ($reading->actions as $action) {
            $this->assertTrue($action->action->isEmpty(), $action->key);
        }
    }

    public function test_two_actions_with_one_id_keep_a_name_of_their_own(): void
    {
        $reading = $this->read($this->weatherSpecification(['paths' => [
            '/one' => ['get' => ['operationId' => 'same']],
            '/two' => ['get' => ['operationId' => 'same']],
        ]]));

        $this->assertSame(['same', 'GET /two'], array_column($reading->actions, 'key'));
    }

    public function test_the_text_of_a_service_loses_what_a_reader_does_not_see(): void
    {
        $reading = $this->read($this->weatherSpecification(['info' => ['title' => "The weather\u{202E}\u{0007}"]]));

        $this->assertSame('The weather', $reading->name);
    }

    public function test_a_specification_that_leads_back_to_itself_ends(): void
    {
        $node = [
            'type' => 'object',
            'properties' => ['next' => ['$ref' => '#/components/schemas/Node']],
        ];

        $reading = $this->read($this->weatherSpecification([
            'security' => [],
            'components' => ['schemas' => ['Node' => $node]],
            'paths' => ['/nodes' => ['post' => [
                'operationId' => 'node',
                'requestBody' => [
                    'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Node']]],
                ],
            ]]],
        ]));

        $this->assertCount(1, $reading->actions);
    }

    public function test_what_is_no_specification_is_refused(): void
    {
        $this->assertRefused(SpecificationRefused::unreadable(), 'just a sentence');
        $this->assertRefused(SpecificationRefused::unreadable(), '{"openapi": ');
        $this->assertRefused(
            SpecificationRefused::unreadable(),
            "openapi: 3.1.0\ninfo: &a { title: One }\npaths: *a\n",
        );

        $this->assertRefused(SpecificationRefused::unsupportedVersion(), $this->weatherSpecification([
            'openapi' => '4.0.0',
        ]));
    }

    public function test_a_specification_without_an_address_asks_for_one_and_takes_the_one_its_owner_names(): void
    {
        $specification = $this->weatherSpecification(['servers' => [['url' => '/v1']]]);

        $this->assertRefused(SpecificationRefused::withoutAddress(), $specification);

        $named = $this->app->make(OpenApiReader::class)->read($specification, address: new Some(self::WEATHER_URL));
        $beside = $this->app
            ->make(OpenApiReader::class)
            ->read($specification, new Some('https://api.weather.example/spec.json'));

        $this->assertSame(self::WEATHER_URL, $named->destination);
        $this->assertSame(self::WEATHER_URL, $beside->destination);
    }

    /**
     * What the reader makes of the spec.
     */
    private function read(string $specification): ServiceReadingData
    {
        return $this->app->make(OpenApiReader::class)->read($specification, new None());
    }

    /**
     * The action with the key.
     */
    private function actionOf(ServiceReadingData $reading, string $key): ReadActionData
    {
        return array_column($reading->actions, null, 'key')[$key];
    }

    /**
     * Expects the spec to be refused for the reason.
     */
    private function assertRefused(SpecificationRefused $expected, string $specification): void
    {
        try {
            $this->read($specification);
        } catch (SpecificationRefused $refused) {
            $this->assertSame($expected->refusal, $refused->refusal);

            return;
        }

        $this->fail('The spec was read.');
    }
}
