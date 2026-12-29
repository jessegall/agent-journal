<?php

declare(strict_types=1);

namespace Tests\Engine\Docker;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\LostDockerConnection;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Console\Exception\NamespaceNotFoundException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LostDockerConnection::class)]
final class LostDockerConnectionTest extends EngineTestCase
{
    public function test_a_docker_whose_socket_takes_no_connection_is_no_error_of_the_journal(): void
    {
        Http::allowStrayRequests();
        config(['journal.docker.socket' => '/nowhere/docker.sock']);

        $failure = $this->failureOfAList();

        $this->assertTrue(LostDockerConnection::is($failure));

        Event::fake([MessageLogged::class]);
        $this->app->make(ExceptionHandler::class)->report($failure);

        Event::assertNotDispatched(MessageLogged::class);
    }

    public function test_another_failed_request_and_an_unknown_command_are_told_apart(): void
    {
        $this->assertFalse(LostDockerConnection::is(new ConnectionException('cURL error 28: Operation timed out')));
        $this->assertFalse(
            $this->app->make(ExceptionHandler::class)->shouldReport(new NamespaceNotFoundException('boost')),
        );
    }

    /**
     * What listing the containers throws.
     */
    private function failureOfAList(): ConnectionException
    {
        try {
            $this->app->make(DockerService::class)->containers();
        } catch (ConnectionException $failure) {
            return $failure;
        }

        $this->fail('The list did not fail.');
    }
}
