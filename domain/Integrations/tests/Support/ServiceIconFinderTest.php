<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Http\Contracts\DnsHostResolver;
use Domain\Integrations\Enums\ImageType;
use Domain\Integrations\Support\ServiceIconFinder;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\NamedHostResolver;

#[TestSubject(ServiceIconFinder::class)]
final class ServiceIconFinderTest extends EngineTestCase
{
    /**
     * The start of an image in PNG.
     */
    private const string PNG = "\x89PNG\r\n\x1a\nweather";

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(DnsHostResolver::class, new NamedHostResolver([
            'weather.example' => ['93.184.215.14'],
            'cdn.weather.example' => ['93.184.215.14'],
            'home.example' => ['192.168.1.20'],
        ]));
    }

    #[TestWith(['<link rel="shortcut icon" href="/mark.png">', 'https://weather.example/mark.png'])]
    #[TestWith(['<link rel="icon" href="mark.png">', 'https://weather.example/mark.png'])]
    #[TestWith(['<link rel="icon" href="//cdn.weather.example/m">', 'https://cdn.weather.example/m'])]
    #[TestWith(['<link rel="apple-touch-icon" href="https://cdn.weather.example/m">', 'https://cdn.weather.example/m'])]
    #[TestWith(['<title>Weather</title>', 'https://weather.example/favicon.ico'])]
    public function test_the_icon_a_page_names_comes_first_and_otherwise_the_usual_one(string $head, string $address): void
    {
        Http::fake([
            'https://weather.example' => Http::response("<html><head>{$head}</head></html>"),
            $address => Http::response(self::PNG, 200, ['Content-Type' => 'text/plain']),
            '*' => Http::response('', 404),
        ]);

        $icon = $this->finder()->find('weather.example')->get();

        $this->assertSame([ImageType::Png, base64_encode(self::PNG)], [$icon->type, $icon->content]);
    }

    /**
     * @param  string  $content
     */
    #[TestWith(['<svg onload="run()"></svg>'])]
    #[TestWith(['<html>Not found</html>'])]
    #[TestWith([''])]
    public function test_what_is_no_image_is_never_taken(string $content): void
    {
        Http::fake(['*' => Http::response($content, 200, ['Content-Type' => 'image/png'])]);

        $this->assertTrue($this->finder()->find('weather.example')->isEmpty());
    }

    public function test_a_private_address_is_never_contacted_also_not_when_a_public_one_sends_on_to_it(): void
    {
        Http::fake([
            'https://weather.example/favicon.ico' => Http::response('', 302, ['Location' => 'https://home.example/i']),
            'https://home.example/*' => Http::response(self::PNG),
            '*' => Http::response('', 404),
        ]);

        $this->assertTrue($this->finder()->find('weather.example')->isEmpty());
        $this->assertTrue($this->finder()->find('home.example')->isEmpty());

        Http::assertNotSent(static fn ($request): bool => str_contains($request->url(), 'home.example'));
    }

    public function test_a_site_that_sends_on_to_its_icon_shows_it_and_one_that_never_stops_does_not(): void
    {
        Http::fake([
            'https://weather.example/favicon.ico' => Http::response('', 302, ['Location' => '/real.ico']),
            'https://weather.example/real.ico' => Http::response("\x00\x00\x01\x00icon"),
            '*' => Http::response('', 404),
        ]);

        $this->assertSame(ImageType::Ico, $this->finder()->find('weather.example')->get()->type);

        Http::swap(new Factory());
        Http::fake(['*' => Http::response('', 302, ['Location' => 'https://weather.example/again'])]);
        $this->forgetSharedServices();

        $this->assertTrue($this->finder()->find('weather.example')->isEmpty());
    }

    /**
     * The finder, with what the test plays.
     */
    private function finder(): ServiceIconFinder
    {
        return $this->app->make(ServiceIconFinder::class);
    }
}
