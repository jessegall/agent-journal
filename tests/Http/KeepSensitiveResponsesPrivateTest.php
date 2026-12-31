<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Middleware\KeepSensitiveResponsesPrivate;
use App\Http\Support\SensitiveRoute;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(KeepSensitiveResponsesPrivate::class)]
final class KeepSensitiveResponsesPrivateTest extends EngineTestCase
{
    public function test_the_answer_of_a_sensitive_route_is_never_stored_and_never_referred_to(): void
    {
        $this->withExceptionHandling();

        $response = $this->post(route('integrations.imports.credentials'));

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
    }

    public function test_what_was_sent_to_a_sensitive_route_is_not_kept_to_refill_its_form(): void
    {
        $this->withExceptionHandling();

        $this->post(route('login.store'), [
            'password' => 'hidden-words',
            'note' => 'hidden-words',
        ])
            ->assertSessionHasErrors()
            ->assertSessionMissing('_old_input');
    }

    public function test_the_front_door_and_the_app_leave_every_sensitive_address_out_of_their_logs(): void
    {
        $routes = $this->app->make(Router::class)->getRoutes()->getRoutes();

        $marked = array_filter(
            $routes,
            static fn (Route $route): bool => isset($route->defaults[SensitiveRoute::DEFAULT]),
        );

        $this->assertNotEmpty($marked);

        $logged = [];

        foreach (['.docker/web/Caddyfile', '.docker/app/Caddyfile'] as $file) {
            $patterns = self::secretPathsOf($file);

            foreach ($marked as $route) {
                $path = '/'.preg_replace('/\{[^}]+\}/', 'x', $route->uri());

                if (! Str::is($patterns, $path)) {
                    $logged[] = "{$file} logs {$path}";
                }
            }
        }

        $this->assertSame([], $logged);
    }

    public function test_any_other_page_may_be_named_to_the_journal_itself(): void
    {
        $this->actor();

        $response = $this->get(route('setup.accounts'));

        $this->assertSame('same-origin', $response->headers->get('Referrer-Policy'));
    }

    /**
     * The paths the file keeps out of its log.
     *
     * @param  string  $file
     * @return list<string>
     */
    private static function secretPathsOf(string $file): array
    {
        $line = Str::match('/@secret path (.+)/', File::get(base_path($file)));

        return explode(' ', $line);
    }
}
