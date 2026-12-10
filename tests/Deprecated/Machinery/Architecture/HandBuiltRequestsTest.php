<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\DecodedResponseBodyScan;
use Tests\Architecture\Support\HandBuiltRequestScan;
use Tests\Architecture\Support\RawRequestBodyScan;
use Tests\Architecture\Support\RepeatedRoutePrefixScan;
use Tests\Architecture\TestCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * Every HTTP request goes through Laravel's HTTP client, the Docker socket included: nothing opens a socket to write a
 * request it built as text, no class writes the same route prefix twice, a method holding it as its base address, and
 * no body goes out as an array written in place, only as a Data object, and no response body is decoded by hand.
 */
final class HandBuiltRequestsTest extends TestCase
{
    private const string FIXTURE = 'tests/Deprecated/Fixtures/HandBuiltRequests';

    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_request_of_the_project_is_built_by_hand(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->faultsIn($folders, new HandBuiltRequestScan()));
    }

    public function test_a_socket_and_a_written_request_line_are_listed_and_the_http_client_is_not(): void
    {
        $faults = $this->faultsIn([base_path(self::FIXTURE)], new HandBuiltRequestScan());
        preg_match_all('#HandBuiltRequests/(\w+)\.php:(\d+)\t#', implode("\n", $faults), $found, PREG_SET_ORDER);

        $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);
        $this->assertSame(
            ['ExecStarter:18', 'ExecStarter:19'],
            $actual,
        );
    }

    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_class_writes_a_route_prefix_twice(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->faultsIn($folders, new RepeatedRoutePrefixScan()));
    }

    public function test_two_requests_on_one_prefix_are_listed_and_a_request_on_a_held_base_is_not(): void
    {
        $faults = $this->faultsIn([base_path(self::FIXTURE)], new RepeatedRoutePrefixScan());
        preg_match_all('#HandBuiltRequests/(\w+)\.php:(\d+)\t#', implode("\n", $faults), $found, PREG_SET_ORDER);

        $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);
        $this->assertSame(
            ['ExecStarter:28', 'ExecStarter:33'],
            $actual,
        );
    }

    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_request_sends_an_array_as_its_body(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->faultsIn($folders, new RawRequestBodyScan()));
    }

    public function test_an_array_body_written_inline_or_in_a_variable_is_listed_and_a_data_body_is_not(): void
    {
        $faults = $this->faultsIn([base_path(self::FIXTURE)], new RawRequestBodyScan());
        preg_match_all('#HandBuiltRequests/(\w+)\.php:(\d+)\t#', implode("\n", $faults), $found, PREG_SET_ORDER);
        $locations = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);
        sort($locations);

        $this->assertSame(['ContainerCreator:21', 'ExecStarter:28'], $locations);
    }

    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_response_body_is_decoded_by_hand(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->faultsIn($folders, new DecodedResponseBodyScan()));
    }

    public function test_a_body_decoded_through_a_variable_is_listed_and_json_is_not(): void
    {
        $faults = $this->faultsIn([base_path(self::FIXTURE)], new DecodedResponseBodyScan());
        preg_match_all('#HandBuiltRequests/(\w+)\.php:(\d+)\t#', implode("\n", $faults), $found, PREG_SET_ORDER);

        $this->assertSame(['ContainerCreator:33'], array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders, HandBuiltRequestScan|RepeatedRoutePrefixScan|RawRequestBodyScan|DecodedResponseBodyScan $scan): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders($scan, $folders) as $path => $results) {
            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
            }
        }

        return $faults;
    }
}
