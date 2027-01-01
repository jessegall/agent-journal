<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Middleware\RunConfirmedRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Fixtures\ConfirmedActions\ConfirmedActionsDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ConfirmsPasswords;
use Tests\Support\EngineTestCase;

#[TestSubject(RunConfirmedRequest::class)]
final class RunConfirmedRequestTest extends EngineTestCase
{
    use ConfirmsPasswords;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ConfirmedActionsDomain::class];
    }

    /**
     * A worker answers many requests, and a controller that stays would serve the next one with what this one had.
     */
    #[TestWith(['/actions/ClearShelfCommand'])]
    #[TestWith(['/shelf/by-middleware'])]
    public function test_the_request_that_waited_leaves_no_controller_for_the_next_one(string $address): void
    {
        $this->openBrowser();
        $this->actingOwner();

        $question = $this->post($address, ['shelf' => 'Fiction']);

        $this->confirmPassword($question)->assertRedirect();

        $route = Route::getRoutes()->match(Request::create($address, Request::METHOD_POST));

        $this->assertNull($route->controller);
    }
}
