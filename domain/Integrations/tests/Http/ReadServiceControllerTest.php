<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Http\Controllers\ReadServiceController;
use Domain\Integrations\Http\Dialogs\ServiceReviewDialog;
use Domain\Integrations\Http\Dialogs\ServiceSignInDialog;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\PlaysRemoteServer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadServiceController::class)]
final class ReadServiceControllerTest extends EngineTestCase
{
    use PlaysRemoteServer;

    public function test_a_pasted_specification_goes_on_to_its_sign_in_and_saves_nothing(): void
    {
        $this->actor();

        $this->assertOpens(ServiceSignInDialog::class, $this->read('openapi', [
            'spec' => $this->weatherSpecification(),
        ]));

        $this->assertSame(0, IntegrationAccount::query()->count());
    }

    public function test_a_specification_without_a_sign_in_goes_straight_to_its_review(): void
    {
        $this->actor();

        $specification = $this->weatherSpecification(['security' => []]);

        $this->assertOpens(ServiceReviewDialog::class, $this->read('openapi', ['spec' => $specification]));
    }

    public function test_a_specification_is_read_from_a_file_and_from_its_address(): void
    {
        $this->actor();

        $file = UploadedFile::fake()->createWithContent('weather.json', $this->weatherSpecification());

        $this->assertOpens(ServiceSignInDialog::class, $this->read('openapi', ['files' => [$file]]));

        Http::fake(['api.weather.example/spec.json' => Http::response($this->weatherSpecification())]);

        $this->assertOpens(
            ServiceSignInDialog::class,
            $this->read('openapi', ['spec' => 'https://api.weather.example/spec.json']),
        );
    }

    /**
     * What cannot be read.
     *
     * @return array<string, array{string, array<string, string>}>
     */
    public static function unreadable(): array
    {
        return [
            'nothing' => ['openapi', ['spec' => '']],
            'a sentence' => ['openapi', ['spec' => 'My weather service']],
            'an address that leads inside' => ['openapi', ['spec' => 'https://inside.example/spec.json']],
            'a server that leads inside' => ['mcp', ['spec' => 'https://inside.example/mcp']],
            'a server by its number' => ['mcp', ['spec' => 'https://127.0.0.1/mcp']],
            'a server without https' => ['mcp', ['spec' => 'http://tools.weather.example/mcp']],
        ];
    }

    /**
     * @param  string  $source
     * @param  array<string, string>  $values
     */
    #[DataProvider('unreadable')]
    public function test_what_cannot_be_read_comes_back_as_an_error_and_asks_nothing_of_anyone(
        string $source,
        array $values,
    ): void {
        Http::fake();

        $this->actor();
        $this->withExceptionHandling();

        $this->read($source, $values)->assertSessionHasErrors();

        Http::assertNothingSent();
    }

    public function test_a_server_is_read_with_its_tools_or_asks_for_a_sign_in_first(): void
    {
        $this->actor();

        $this->playServer();
        $this->assertOpens(ServiceReviewDialog::class, $this->read('mcp', ['spec' => self::SERVER_URL]));
    }

    public function test_a_server_that_wants_a_sign_in_first_goes_on_to_it(): void
    {
        $this->actor();

        $this->playServer(wantsSignIn: true);
        $this->assertOpens(ServiceSignInDialog::class, $this->read('mcp', ['spec' => self::SERVER_URL]));
    }

    public function test_a_server_that_shows_its_tools_to_anyone_still_asks_for_the_sign_in_it_names(): void
    {
        $this->actor();

        $this->playServer(openSignIn: new Some([]));
        $this->assertOpens(ServiceSignInDialog::class, $this->read('mcp', ['spec' => self::SERVER_URL]));
    }

    /**
     * Sends what a service is read from.
     *
     * @param  string  $source
     * @param  array<string, mixed>  $values
     * @return TestResponse
     */
    private function read(string $source, array $values): TestResponse
    {
        return $this->from(route('integrations.index'))
            ->post(route('integrations.services.read', $source), $values);
    }

    /**
     * Expects the dialog to be the next step.
     *
     * @param  class-string  $dialog
     * @param  TestResponse  $response
     * @return void
     */
    private function assertOpens(string $dialog, TestResponse $response): void
    {
        $response->assertSessionHasNoErrors()->assertInertiaFlash('dialog.key', DialogReferenceData::to($dialog)->key);
    }
}
