<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Http\Screens\Dto\TriedPage;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation;
use Throwable;

/**
 * Opens one address in this program, as a browser would, and says how it went.
 */
final readonly class PageTry
{
    /**
     * How many redirects in a row are followed.
     */
    private const int MOST_REDIRECTS = 5;

    public function __construct(private Kernel $kernel) {}

    /**
     * The page at the address, after its redirects.
     */
    public function open(string $address): TriedPage
    {
        $path = $address;

        for ($redirects = 0; $redirects <= self::MOST_REDIRECTS; $redirects++) {
            $request = Request::create($path);
            $response = $this->kernel->handle($request);

            $this->kernel->terminate($request, $response);

            if (! $response->isRedirection()) {
                return $this->judge($address, $response);
            }

            $path = (string) $response->headers->get('Location');
        }

        return TriedPage::failed($address, __('core.screens.page_try.open.why'));
    }

    /**
     * A page that cannot read a sealed value was not tried, as a copy has another key than the journal.
     */
    private function judge(string $address, HttpFoundation\Response $response): TriedPage
    {
        $thrown = $response instanceof Response ? $response->exception : null;

        $cause = $thrown;

        while ($cause instanceof Throwable) {
            if ($cause instanceof DecryptException) {
                return TriedPage::notTried($address);
            }

            $cause = $cause->getPrevious();
        }

        if (! $response->isServerError()) {
            return TriedPage::opened($address);
        }

        $why = $thrown instanceof Throwable ? $thrown->getMessage() : __('core.screens.page_try.judge.why', [
            'get_status_code' => $response->getStatusCode(),
        ]);

        return TriedPage::failed($address, $why);
    }
}
