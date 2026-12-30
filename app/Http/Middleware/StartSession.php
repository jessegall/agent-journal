<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Support\WalledRoute;
use Closure;
use Illuminate\Cache\MemoizedStore;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Session\CacheBasedSessionHandler;
use Illuminate\Session\Middleware;
use Illuminate\Session\Store;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Override;

/**
 * Starts the session of a request and saves it after. A read the page makes writes nothing when it changed nothing, so
 * a slow one never puts an older session over what a save beside it left, such as why it was refused.
 */
final class StartSession extends Middleware\StartSession
{
    /**
     * The name under which a read of the page keeps the session as it was at its start.
     */
    private const string LOADED = '__loaded_session__';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function startSession(Request $request, $session)
    {
        if (! $this->isPageRead($request)) {
            return parent::startSession($request, $session);
        }

        [$isRead, $started] = $this->readOnce($session, fn (): array => [
            $this->isStoredRead($request, $session),
            parent::startSession($request, $session),
        ]);

        if (! $isRead) {
            return $started;
        }

        $request->attributes->set(self::LOADED, $started->all());

        if ($this->showsFlashed($request)) {
            $this->useUpFlashed($started);
        }

        return $started;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function saveSession($request): void
    {
        $session = $request->session();

        if ($this->isUnchangedRead($request, $session)) {
            $this->renew($session);

            return;
        }

        parent::saveSession($request);
    }

    /**
     * Keeps the address of a walled answer, such as a frame, from being one to go back to.
     */
    #[Override]
    protected function storeCurrentUrl(Request $request, $session)
    {
        if (! WalledRoute::isReached($request)) {
            parent::storeCurrentUrl($request, $session);
        }
    }

    /**
     * Whether a page that is open, or a frame on one, makes the request, and only to read.
     */
    private function isPageRead(Request $request): bool
    {
        return $request->isMethodSafe() && ($request->ajax() || WalledRoute::isReached($request));
    }

    /**
     * Whether the page reads with a session kept from an earlier request.
     */
    private function isStoredRead(Request $request, Session $session): bool
    {
        return $this->isPageRead($request) && $this->storedContentOf($session)->isDefined();
    }

    /**
     * What the work gives, while the session comes only once from a store that is a cache.
     *
     * @template T
     *
     * @param  Session  $session
     * @param  Closure(): T  $work
     * @return T
     */
    private function readOnce(Session $session, Closure $work): mixed
    {
        $handler = $session->getHandler();
        $cache = $handler instanceof CacheBasedSessionHandler ? $handler->getCache() : null;

        if (! $session instanceof Store || ! $cache instanceof Repository) {
            return $work();
        }

        $memo = new Repository(new MemoizedStore('session', $cache));

        $session->setHandler(new CacheBasedSessionHandler($memo, $this->manager->getSessionConfig()['lifetime']));

        try {
            return $work();
        } finally {
            $session->setHandler($handler);
        }
    }

    /**
     * What the store keeps of the session; none for one that is new or has ended.
     *
     * @param  Session  $session
     * @return Option<string>
     */
    private function storedContentOf(Session $session): Option
    {
        $content = $session->getHandler()->read($session->getId());

        if (is_string($content) && Str::length($content) > 0) {
            return new Some($content);
        }

        return new None();
    }

    /**
     * Whether the read left the session as it was, but for the flashed values it showed.
     */
    private function isUnchangedRead(Request $request, Session $session): bool
    {
        if (! $request->attributes->has(self::LOADED)) {
            return false;
        }

        $loaded = $request->attributes->get(self::LOADED);
        $flashed = $this->flashedNames($request);

        return Arr::except($loaded, $flashed) === Arr::except($session->all(), $flashed);
    }

    /**
     * Whether the user sees what an earlier request flashed; a read no user made shows them nothing.
     */
    private function showsFlashed(Request $request): bool
    {
        if ($request->prefetch() || RecordActorSign::isAutomatic($request) || WalledRoute::isReached($request)) {
            return false;
        }

        return $this->flashedNames($request) !== [];
    }

    /**
     * The names of the flashed values the session held at the start of the read.
     *
     * @param  Request  $request
     * @return list<string>
     */
    private function flashedNames(Request $request): array
    {
        $flashed = Arr::array($request->attributes->get(self::LOADED), '_flash.old', []);

        return array_values(array_filter($flashed, is_string(...)));
    }

    /**
     * Takes the flashed values out of the stored session at the start of the read, so none flashed beside it goes too.
     */
    private function useUpFlashed(Session $session): void
    {
        $stored = clone $session;

        $stored->save();
    }

    /**
     * Keeps the session as long as any other request does, without writing its content where the store can do so.
     */
    private function renew(Session $session): void
    {
        $handler = $session->getHandler();
        $id = $session->getId();

        if ($handler instanceof CacheBasedSessionHandler) {
            $handler->getCache()->touch($id, $this->getSessionLifetimeInSeconds());

            return;
        }

        foreach ($this->storedContentOf($session) as $content) {
            $handler->write($id, $content);
        }
    }
}
