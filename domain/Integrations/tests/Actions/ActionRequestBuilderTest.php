<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Actions;

use Domain\Integrations\Actions\ActionRequestBuilder;
use Domain\Integrations\Data\PreparedRequestData;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Tests\Support\SeedsServices;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ActionRequestBuilder::class)]
final class ActionRequestBuilderTest extends EngineTestCase
{
    use SeedsServices;

    public function test_each_argument_stands_in_the_position_its_owner_reviewed(): void
    {
        $read = $this->build('forecast', [
            'city' => 'Den Haag/../x?y',
            'days' => 3,
        ]);

        $this->assertSame('/forecast/Den%20Haag%2F..%2Fx%3Fy?days=3', $read->pathWithQuery());

        $alert = $this->build('createAlert', [
            'city' => 'Gent',
            'level' => 2,
        ]);

        $this->assertSame([
            'city' => 'Gent',
            'level' => 2,
        ], $alert->body);
    }

    /**
     * Arguments that do not fit, each with the action it is given to.
     *
     * @return array<string, array{string, array<string, mixed>}>
     */
    public static function wrongArguments(): array
    {
        return [
            'one is missing' => ['forecast', ['days' => 3]],
            'one is unknown' => [
                'forecast',
                [
                    'city' => 'Gent',
                    'url' => 'https://other.example',
                ],
            ],
            'another type' => [
                'forecast',
                [
                    'city' => 'Gent',
                    'days' => '3',
                ],
            ],
            'too long' => ['forecast', ['city' => str_repeat('a', 41)]],
            'a step up' => ['forecast', ['city' => '..']],
            'nothing' => ['forecast', ['city' => '']],
            'a line break' => ['forecast', ['city' => "Gent\r\nHost: x"]],
            'out of bounds' => [
                'createAlert',
                [
                    'city' => 'Gent',
                    'level' => 6,
                ],
            ],
        ];
    }

    /**
     * @param  string  $action
     * @param  array<string, mixed>  $arguments
     */
    #[DataProvider('wrongArguments')]
    public function test_an_argument_that_does_not_fit_is_refused(string $action, array $arguments): void
    {
        $this->expectException(ActionRefused::class);

        $this->build($action, $arguments);
    }

    /**
     * The request of the weather service's action with the arguments.
     *
     * @param  string  $key
     * @param  array<string, mixed>  $arguments
     * @return PreparedRequestData
     */
    private function build(string $key, array $arguments): PreparedRequestData
    {
        $actions = array_column($this->weatherDraft($this->weatherSpecification())->reading->actions, 'action', 'key');

        return $this->app->make(ActionRequestBuilder::class)->build($actions[$key]->get(), $arguments);
    }
}
