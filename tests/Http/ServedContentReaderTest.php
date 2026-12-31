<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Utils\SensitiveTextMasker;
use App\Http\Support\ServedContentReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\HeaderBag;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ServedContentReader::class)]
final class ServedContentReaderTest extends EngineTestCase
{
    public function test_what_a_request_sent_is_kept_with_its_passwords_masked(): void
    {
        $request = Request::create('/accounts', 'POST', [
            'name' => 'Work',
            'login' => ['password' => 'fake-password'],
        ]);

        $sent = json_decode(ServedContentReader::bodyOfRequest($request)->get(), true);

        $this->assertSame([
            'name' => 'Work',
            'login' => ['password' => SensitiveTextMasker::MASK],
        ], $sent);
    }

    public function test_a_file_is_kept_as_its_name_and_size(): void
    {
        $file = UploadedFile::fake()->createWithContent('notes.txt', 'private words');
        $request = Request::create('/uploads', 'POST', files: ['file' => $file]);

        $sent = ServedContentReader::bodyOfRequest($request)->get();

        $this->assertStringContainsString('notes.txt', $sent);
        $this->assertStringNotContainsString('private words', $sent);
    }

    public function test_an_upload_that_was_moved_to_its_place_is_named_without_its_size(): void
    {
        $file = UploadedFile::fake()->create('files.tar', 3);
        $request = Request::create('/files', 'POST', files: ['archive' => $file]);

        unlink($file->getPathname());

        $this->assertSame(['archive' => 'files.tar'], json_decode(ServedContentReader::bodyOfRequest($request)->get(), true));
    }

    public function test_a_cookie_and_a_key_in_the_headers_are_masked(): void
    {
        $headers = new HeaderBag([
            'Cookie' => 'fake-session',
            'Authorization' => 'Bearer fake-key',
            'Accept' => 'text/html',
        ]);

        $kept = json_decode(ServedContentReader::headersOf($headers)->get(), true);

        $this->assertSame([
            'cookie' => SensitiveTextMasker::MASK,
            'authorization' => SensitiveTextMasker::MASK,
            'accept' => 'text/html',
        ], $kept);
    }

    public function test_json_that_came_back_is_kept_and_a_page_is_not(): void
    {
        $json = ServedContentReader::bodyOfResponse(new JsonResponse([
            'token' => 'fake-token',
            'count' => 2,
        ]));

        $page = ServedContentReader::bodyOfResponse(new Response('<html></html>'));
        $actual = json_decode($json->get(), true);

        $this->assertSame([
            'token' => SensitiveTextMasker::MASK,
            'count' => 2,
        ], $actual);

        $this->assertTrue($page->isEmpty());
    }

    public function test_what_a_page_is_told_once_is_left_out(): void
    {
        $kept = ServedContentReader::bodyOfResponse(new JsonResponse([
            'component' => 'artifacts/Show',
            'flash' => ['madeLink' => 'https://journal.example/view#a-very-secret-word'],
        ]));

        $this->assertSame(['component' => 'artifacts/Show'], json_decode($kept->get(), true));
    }

    public function test_a_long_text_is_cut(): void
    {
        $request = Request::create('/messages', 'POST', ['text' => str_repeat('a', 30000)]);

        $sent = ServedContentReader::bodyOfRequest($request)->get();

        $this->assertLessThan(20200, strlen($sent));
    }

    public function test_a_very_large_answer_is_left_out_without_being_read(): void
    {
        $kept = ServedContentReader::bodyOfResponse(new JsonResponse(['text' => str_repeat('a', 150000), 'token' => 'fake-token']));

        $this->assertLessThan(1000, strlen($kept->get()));
        $this->assertStringNotContainsString('fake-token', $kept->get());
    }

    public function test_a_request_that_sent_nothing_keeps_nothing(): void
    {
        $this->assertTrue(ServedContentReader::bodyOfRequest(Request::create('/accounts'))->isEmpty());
    }
}
