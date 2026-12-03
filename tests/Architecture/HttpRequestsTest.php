<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\DomainFiles;
use Tests\Architecture\Support\HttpRequestScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * An outgoing HTTP request is built and sent in a method of its own, named for the call: a private method that sends
 * only that request, or a method of a client class (such as the DockerClient) that holds one endpoint each. What the
 * HTTP client returned is a response, so a variable holding it is named $response, never $answer.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the app and the domains.')]
final class HttpRequestsTest extends TestCase
{
    private const string HOW_TO_PLACE = 'Build and send each of these HTTP requests in a private method of its own, '
        ."named for the call, and let the public method call it:\n";

    private const string HOW_TO_NAME = 'Name each of these variables $response, '
        ."since it holds what the HTTP client returned:\n";

    private const string CLIENT_SUFFIX = 'Client';

    public function test_every_http_request_sits_in_a_method_of_its_own(): void
    {
        $misplaced = [];

        foreach (self::requestsByFile() as $path => $requests) {
            foreach (array_filter($requests, self::isMisplaced(...)) as $request) {
                $misplaced[] = "{$path}:{$request['line']} {$request['class']}::{$request['method']}";
            }
        }

        $this->assertNoResults($misplaced, self::HOW_TO_PLACE.implode("\n", $misplaced));
    }

    public function test_what_the_http_client_returned_is_named_response(): void
    {
        $misnamed = [];

        foreach (self::requestsByFile() as $path => $requests) {
            foreach (array_filter($requests, self::isMisnamed(...)) as $request) {
                $misnamed[] = "{$path}:{$request['line']} \${$request['variable']}";
            }
        }

        $this->assertNoResults($misnamed, self::HOW_TO_NAME.implode("\n", $misnamed));
    }

    public function test_an_inline_request_and_a_response_named_otherwise_are_caught(): void
    {
        $fixture = base_path('tests/Fixtures/Architecture/HttpRequests/SendsRequests.php');
        $requests = ScanCache::findings(new HttpRequestScan(), [$fixture]);

        $misplaced = array_column(array_filter($requests, self::isMisplaced(...)), 'method');
        $misnamed = array_column(array_filter($requests, self::isMisnamed(...)), 'variable');

        $this->assertSame(['inlineRequest', 'heldAsAnswer', 'pingTwice', 'pingTwice'], array_values($misplaced));
        $this->assertSame(['answer'], array_values($misnamed));
        $this->assertCount(5, $requests);
    }

    /**
     * @return array<string, list<array{
     *     line: int,
     *     class: string,
     *     method: string,
     *     isPrivate: bool,
     *     requestCount: int,
     *     variable: string|null,
     * }>>
     */
    private static function requestsByFile(): array
    {
        $requestsByFile = [];
        $folders = [app_path(), ...DomainFiles::domainCode()];

        foreach (ScanCache::findingsInFolders(new HttpRequestScan(), $folders) as $path => $requests) {
            $requestsByFile[substr($path, strlen(base_path()) + 1)] = $requests;
        }

        return $requestsByFile;
    }

    /**
     * A request shares its method with another, or sits in a method other code can call outside a client class.
     *
     * @param  array{class: string, isPrivate: bool, requestCount: int}  $request
     */
    private static function isMisplaced(array $request): bool
    {
        $isClient = str_ends_with($request['class'], self::CLIENT_SUFFIX);

        return $request['requestCount'] > 1 || (! $request['isPrivate'] && ! $isClient);
    }

    /**
     * @param  array{variable: string|null}  $request
     */
    private static function isMisnamed(array $request): bool
    {
        return $request['variable'] !== null && $request['variable'] !== 'response';
    }
}
