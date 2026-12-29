<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Archives;

use App\Engine\Http\Contracts\DnsHostResolver;
use Closure;
use Domain\Toolkits\Archives\PublicFileDownloader;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\RequestInterface;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;
use Tests\Support\NamedHostResolver;
use Tests\Support\Storage\TestStorage;

#[TestSubject(PublicFileDownloader::class)]
final class PublicFileDownloaderTest extends EngineTestCase
{
    private const string LINK = 'https://releases.example/tool.zip';

    /**
     * @return void
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(DnsHostResolver::class, new NamedHostResolver([
            'releases.example' => ['93.184.215.14'],
            'files.example' => ['93.184.215.15'],
            'inner.example' => ['10.0.0.1'],
            'mixed.example' => ['93.184.215.14', '127.0.0.1'],
        ]));
    }

    public function test_a_file_arrives_through_a_redirect_to_another_public_site(): void
    {
        Http::fake([
            self::LINK => Http::response('', 302, ['Location' => 'https://files.example/tool.zip?signature=abc']),
            'https://files.example/*' => Http::response('bytes'),
        ]);

        $path = $this->path();

        $this->downloads()->fetch(self::LINK, hash('sha256', 'bytes'), $path);

        $this->assertSame('bytes', file_get_contents($path));
    }

    #[DataProvider('refusedLinks')]
    public function test_a_link_that_is_not_public_https_is_refused_without_a_request(string $link): void
    {
        Http::fake();

        $this->assertThrows(
            fn () => $this->downloads()->fetch($link, str_repeat('0', 64), $this->path()),
            ArchiveRefused::class,
        );

        Http::assertNothingSent();
    }

    public function test_a_redirect_to_an_inner_address_is_not_followed(): void
    {
        Http::fake([self::LINK => Http::response('', 302, ['Location' => 'https://inner.example/secrets'])]);

        $this->assertThrows(
            fn () => $this->downloads()->fetch(self::LINK, str_repeat('0', 64), $this->path()),
            ArchiveRefused::class,
        );

        Http::assertSentCount(1);
    }

    public function test_a_chain_of_redirects_ends_after_the_third(): void
    {
        Http::fake(['*' => Http::response('', 302, ['Location' => self::LINK])]);

        $this->assertThrows(
            fn () => $this->downloads()->fetch(self::LINK, str_repeat('0', 64), $this->path()),
            ArchiveRefused::class,
        );

        Http::assertSentCount(4);
    }

    public function test_bytes_unlike_the_digest_are_refused_with_both_digests(): void
    {
        Http::fake([self::LINK => Http::response('changed')]);

        $this->expectExceptionObject(ArchiveRefused::digest(hash('sha256', 'changed'), str_repeat('a', 64)));

        $this->downloads()->fetch(self::LINK, str_repeat('a', 64), $this->path());
    }

    public function test_a_file_arrives_through_the_real_client(): void
    {
        $path = $this->path();

        $this->fromSite('/tool.zip', function () use ($path): void {
            $this->downloads()->fetch(self::LINK, hash('sha256', 'bytes'), $path);
        });

        $this->assertSame('bytes', file_get_contents($path));
    }

    public function test_a_file_larger_than_a_tool_may_be_is_refused_before_it_arrives(): void
    {
        $this->expectExceptionObject(ArchiveRefused::tooLarge());

        $this->fromSite('/large', function (): void {
            $this->downloads()->fetch(self::LINK, str_repeat('a', 64), $this->path());
        });
    }

    /**
     * Does the work while every request really goes out, to the path of a site on this machine.
     *
     * @param  string  $path
     * @param  Closure(): void  $work
     */
    private function fromSite(string $path, Closure $work): void
    {
        $site = MockServer::start(base_path('tests/Fixtures/Http/file-site.php'), ['FILE_BYTES' => 'bytes']);
        $address = Utils::uriFor($site->address().$path);

        Http::globalRequestMiddleware(
            static fn (RequestInterface $request): RequestInterface => $request->withUri($address),
        );

        try {
            $work();
        } finally {
            $site->stop();
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function refusedLinks(): array
    {
        return [
            'plain http' => ['http://releases.example/tool.zip'],
            'a file' => ['file:///etc/passwd'],
            'an inner address' => ['https://inner.example/tool.zip'],
            'a name with a public and an inner address' => ['https://mixed.example/tool.zip'],
            'a login in the link' => ['https://user:secret@releases.example/tool.zip'],
            'only a user name in the link' => ['https://user@releases.example/tool.zip'],
            'an address in place of a name' => ['https://127.0.0.1/tool.zip'],
            'two hosts in one link' => ['https://releases.example\\@inner.example/tool.zip'],
            'another port' => ['https://releases.example:8443/tool.zip'],
            'a name that leads nowhere' => ['https://nowhere.example/tool.zip'],
        ];
    }

    /**
     * A new place for a test to have a file written, as tests run side by side.
     */
    private function path(): string
    {
        $path = base_path(TestStorage::temporaryFile('download', 'zip'));

        File::ensureDirectoryExists(dirname($path));

        return $path;
    }

    /**
     * The downloader as the engine makes it.
     */
    private function downloads(): PublicFileDownloader
    {
        return $this->app->make(PublicFileDownloader::class);
    }
}
