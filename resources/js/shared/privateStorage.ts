import { router } from "@inertiajs/vue3";

/** What stands before the key of anything a user wrote that this browser keeps, so all of it goes at the sign-out. */
export const PRIVATE = "private:";

const SIGN_OUT = "/logout";

/** Forgets what the user wrote and did not send, once the user signs out. */
export function forgetPrivateAtSignOut(): () => void {
    return router.on("before", (event) => {
        if (event.detail.visit.url.pathname === SIGN_OUT) forgetPrivate();
    });
}

export function forgetPrivate(): void {
    try {
        for (const key of Object.keys(window.localStorage)) {
            if (key.startsWith(PRIVATE)) window.localStorage.removeItem(key);
        }
    } catch {
        // A browser that keeps nothing has nothing to forget.
    }
}
