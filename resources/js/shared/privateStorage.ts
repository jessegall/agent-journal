import { logout } from "@/routes";
import type { RouterHandlers, RouterMiddleware } from "@/framework/routerMiddleware";

/** What stands before the key of anything a user wrote that this browser keeps, so all of it goes at the sign-out. */
export const PRIVATE = "private:";

/** Forgets what the user wrote and did not send, once the user signs out. */
export class PrivateStorageMiddleware implements RouterMiddleware {
    handlers(): RouterHandlers {
        return {
            before: ({ visit }) => {
                if (visit.url.pathname === logout.url()) forgetPrivate();
            },
        };
    }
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
