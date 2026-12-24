<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use App\Engine\Http\Contracts\DnsHostResolver;
use Domain\JournalLinks\Support\HeldFiles;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\Support\EngineTestCase;
use Tests\Support\NamedHostResolver;

/**
 * Two journals in one: this journal is guest and host of itself. What it asks the address of the host goes to its own
 * routes, and a test can break the line or lose the answers.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait JournalPair
{
    /**
     * The address of the journal that invites.
     */
    private const string HOST = 'https://host.example';

    /**
     * How many of the next questions never arrive.
     */
    private int $broken = 0;

    /**
     * How many of the next files never arrive, while the line itself works.
     */
    private int $brokenFiles = 0;

    /**
     * How many of the next answers are lost after the host did its work.
     */
    private int $lost = 0;

    /**
     * What the host answers whatever it is asked, in place of its own answer; its own when there is none.
     */
    private PromiseInterface|null $fixedAnswer = null;

    /**
     * Connects the two.
     */
    protected function setUpJournalPair(): void
    {
        $this->fakeSecrets();
        $this->app->instance(DnsHostResolver::class, new NamedHostResolver([
            'host.example' => ['93.184.215.14'],
            'inside.example' => ['10.0.0.7'],
        ]));

        Storage::fake('uploads');
        Storage::fake(HeldFiles::DISK);

        Http::preventStrayRequests();
        Http::fake(['host.example/*' => $this->answerOfHost(...)]);
    }

    /**
     * The link of an invite with the code.
     */
    private function linkOf(string $code, string $address = self::HOST): string
    {
        return "{$address}/journal-invites/{$code}";
    }

    /**
     * What the host answers, unless the line is broken.
     */
    private function answerOfHost(Request $request): PromiseInterface
    {
        if ($this->broken > 0) {
            $this->broken--;

            return Http::failedConnection()($request);
        }

        if ($this->fixedAnswer !== null) {
            return $this->fixedAnswer;
        }

        $this->withExceptionHandling();

        $path = (string) parse_url($request->url(), PHP_URL_PATH);
        $headers = ['Authorization' => $request->header('Authorization')[0] ?? ''];

        if (Str::contains($path, '/files')) {
            return $this->answerAboutFile($request, $path, $headers);
        }

        $answer = $this->postJson($path, $request->data(), $headers);

        if ($this->lost > 0) {
            $this->lost--;

            return Http::failedConnection()($request);
        }

        return Http::response((string) $answer->getContent(), $answer->getStatusCode());
    }

    /**
     * What the host answers to a file it is given or asked for.
     *
     * @param  Request  $request
     * @param  string  $path
     * @param  array<string, string>  $headers
     * @return PromiseInterface
     */
    private function answerAboutFile(Request $request, string $path, array $headers): PromiseInterface
    {
        if ($this->brokenFiles > 0) {
            $this->brokenFiles--;

            return Http::failedConnection()($request);
        }

        if ($request->method() === 'GET') {
            $answer = $this->get($path, $headers);
            $isGiven = $answer->baseResponse instanceof StreamedResponse;

            return Http::response($isGiven ? $answer->streamedContent() : '', $answer->getStatusCode());
        }

        $parts = array_column($request->data(), 'contents', 'name');
        $file = UploadedFile::fake()->createWithContent('file', (string) stream_get_contents($parts['file']));

        return Http::response('', $this->post($path, ['id' => $parts['id'], 'file' => $file], $headers)->getStatusCode());
    }
}
