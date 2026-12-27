<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Middleware\SecurityHeaderMiddleware;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Vite;
use Illuminate\Routing\Router;
use Illuminate\Support\HtmlString;
use Illuminate\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SecurityHeaderMiddleware::class)]
final class SecurityHeaderMiddlewareTest extends EngineTestCase
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(Vite::class, new class extends Vite
        {
            #[Override]
            public function __invoke($entrypoints, $buildFolder = null): HtmlString
            {
                return new HtmlString();
            }

            #[Override]
            public function isRunningHot(): bool
            {
                return false;
            }
        });
    }

    public function test_a_page_loads_and_calls_the_journal_alone_and_is_framed_by_nobody_else(): void
    {
        $this->actor();

        $response = $this->get('/settings')->assertOk();
        $policy = explode('; ', (string) $response->headers->get('Content-Security-Policy'));

        $this->assertContains("default-src 'self'", $policy);
        $this->assertContains("img-src 'self' data: blob:", $policy);
        $this->assertContains("connect-src 'self' ws://localhost:54700 wss://localhost:54700", $policy);
        $this->assertContains("frame-ancestors 'self'", $policy);
        $this->assertContains("object-src 'none'", $policy);
        $this->assertCommonHeaders($response);
    }

    public function test_a_page_starts_with_its_colours_in_the_one_script_the_policy_allows_in_it(): void
    {
        $this->actor();

        $response = $this->get('/settings')->assertOk();
        $policy = explode('; ', (string) $response->headers->get('Content-Security-Policy'));
        $page = (string) $response->getContent();

        preg_match_all('~<script>(.*?)</script>~s', $page, $scripts);

        $digest = base64_encode(hash('sha256', $scripts[1][0], binary: true));

        $this->assertCount(1, $scripts[1]);
        $this->assertContains("script-src 'self' 'sha256-{$digest}'", $policy);
        $this->assertLessThan(strpos($page, '</head>'), strpos($page, $scripts[0][0]));
    }

    public function test_the_first_colours_are_those_of_the_style_sheet(): void
    {
        $page = $this->app->make(Filesystem::class)->get(resource_path('views/app.blade.php'));
        $styles = $this->app->make(Filesystem::class)->get(resource_path('css/app.css'));

        preg_match_all('~background: (#[0-9a-f]{6})~', $page, $first);
        preg_match_all('~--bg: (#[0-9a-f]{6})~', $styles, $drawn);

        $this->assertSame($drawn[1], $first[1]);
    }

    public function test_a_refusal_and_an_address_without_a_page_carry_them_too(): void
    {
        $this->actor();

        $this->withExceptionHandling();

        $response = $this->get('/no-such-page')->assertNotFound();

        $this->assertStringContainsString("default-src 'self'", (string) $response->headers->get('Content-Security-Policy'));
        $this->assertCommonHeaders($response);
    }

    public function test_a_browser_stays_on_https_only_once_it_came_there(): void
    {
        $this->get('/up')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/up')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_no_address_gives_the_files_of_the_private_disk(): void
    {
        $this->assertFalse($this->app->make(Router::class)->has('storage.local'));
    }

    /**
     * Asserts the headers every answer has.
     */
    private function assertCommonHeaders(TestResponse $response): void
    {
        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'same-origin');
    }
}
