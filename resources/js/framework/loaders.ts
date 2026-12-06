import type { Page, VisitOptions } from "@inertiajs/core";
import { router, usePage } from "@inertiajs/vue3";
import { newRequestId } from "@shared/requestId";

/**
 * The header that names the loader a call reads; a visit that carries it is a loader call, never a page read.
 */
export const LOADER_HEADER = "X-Journal-Loader";

/**
 * A loader the server declares: its key, which the call names in its header, and the prop its answer comes back
 * under; the input and answer types ride along for the type checker only.
 */
export type Loader<I, O> = { readonly key: string; readonly replyKey: string; readonly input?: I; readonly answer?: O };

/**
 * How one loader call was answered: its value, the message of each invalid field, or unavailable, the same whatever the
 * reason.
 */
export type LoaderReply<O> =
    | { status: "ok"; value: O }
    | { status: "invalid"; errors: Record<string, string> }
    | { status: "unavailable" };

/**
 * A loader call that got no answer: the server answered with this status, or with null the answer never arrived.
 */
export class LoaderFailed extends Error {
    constructor(public readonly status: number | null) {
        super(status === null ? "The loader answer did not arrive." : `The loader was answered with ${status}.`);
    }
}

export class LoaderReplyInvalid extends LoaderFailed {
    constructor() {
        super(null);
        this.message = "The loader reply is malformed.";
    }
}

/**
 * A loader call cancelled before it was answered, such as by leaving the page; a component leaves it unshown.
 */
export class LoaderCancelled extends Error {
    constructor() {
        super("The loader call was cancelled.");
    }
}

const FAILURE = "loaderFailure";

/**
 * One loader call by a same-page partial reload of the loader's prop alone: nothing else on the page is held up,
 * replaced, scrolled or cleared, the form errors on the page included.
 */
export function load<I, O>(loader: Loader<I, O>, input: I): Promise<LoaderReply<O>> {
    return loadAfter(loader, input, (options) => router.reload(options));
}

/**
 * The same call riding on a write: send posts with the options, Inertia follows the write's redirect with the loader's
 * headers, and the answer settles from the page it lands on.
 */
export function loadAfter<I, O>(
    loader: Loader<I, O>,
    input: I,
    send: (options: VisitOptions) => void,
): Promise<LoaderReply<O>> {
    const token = nextToken();

    return new Promise((resolve, refuse) => {
        let isSettled = false;
        const settle = (props: Page["props"]) => {
            const reply = replyFor<O>(loader, token, props);
            router.replaceProp(loader.replyKey, undefined);
            router.replaceProp(FAILURE, undefined);
            isSettled = true;

            if (reply instanceof LoaderFailed) {
                refuse(reply);
            } else if (reply === undefined) {
                refuse(new LoaderFailed(null));
            } else {
                resolve(reply);
            }
        };
        const fail = (error: Error) => {
            isSettled = true;
            refuse(error);
        };

        send({
            only: [loader.replyKey, FAILURE],
            async: true,
            preserveState: true,
            preserveScroll: true,
            preserveUrl: true,
            preserveErrors: true,
            headers: { [LOADER_HEADER]: loader.key, "X-Journal-Loader-Input": encodedCall(token, input) },
            onSuccess: (page) => settle(page.props),
            // The page's own form errors come back with the answer; the answer is read all the same.
            onError: () => settle(usePage().props),
            onHttpException: (response) => {
                fail(new LoaderFailed(response.status));

                return false;
            },
            onNetworkError: () => {
                fail(new LoaderFailed(null));

                return false;
            },
            onCancel: () => fail(new LoaderCancelled()),
            // A visit whose answer was dropped on its way, such as one found stale, ends with no other callback.
            onFinish: () => {
                if (!isSettled) {
                    fail(new LoaderCancelled());
                }
            },
        });
    });
}

/**
 * The answer a page carries for this call alone: under the loader's prop when it answered, under loaderFailure when it
 * did not; another call's answer, by its token, is none of this call's.
 */
function replyFor<O>(
    loader: Loader<unknown, O>,
    token: string,
    props: Page["props"],
): LoaderReply<O> | LoaderReplyInvalid | undefined {
    const replied: unknown = props[loader.replyKey];
    const failed: unknown = props[FAILURE];

    if (hasToken(replied, token)) {
        return decodeReply<O>(replied);
    }

    if (hasToken(failed, token)) {
        return decodeReply<O>(failed);
    }

    return isMalformedReply(replied) || isMalformedReply(failed) ? new LoaderReplyInvalid() : undefined;
}

function isReplyObject(reply: unknown): reply is Record<string, unknown> {
    return typeof reply === "object" && reply !== null && !Array.isArray(reply);
}

function hasToken(reply: unknown, token: string): reply is Record<string, unknown> {
    return isReplyObject(reply) && reply.token === token;
}

function isMalformedReply(reply: unknown): boolean {
    return reply !== undefined && (!isReplyObject(reply) || typeof reply.token !== "string");
}

/** The generated loader declares the success payload type. The reply tag and required fields are checked here. */
function decodeReply<O>(reply: Record<string, unknown>): LoaderReply<O> | LoaderReplyInvalid;
function decodeReply(reply: Record<string, unknown>): LoaderReply<unknown> | LoaderReplyInvalid {
    switch (reply.status) {
        case "ok":
            if (Object.hasOwn(reply, "value") && reply.value !== undefined) {
                return { status: "ok", value: reply.value };
            }
            break;
        case "invalid":
            if (isFieldErrors(reply.errors)) {
                return { status: "invalid", errors: reply.errors };
            }
            break;
        case "unavailable":
            return { status: "unavailable" };
    }

    return new LoaderReplyInvalid();
}

function isFieldErrors(value: unknown): value is Record<string, string> {
    return typeof value === "object" && value !== null && !Array.isArray(value)
        && Object.values(value).every((message) => typeof message === "string");
}

function nextToken(): string {
    return `call-${newRequestId()}`;
}

/**
 * The call's token and input as the server's LoaderInput reads them: base64url of their UTF-8 JSON.
 */
function encodedCall(token: string, input: unknown): string {
    const bytes = new TextEncoder().encode(JSON.stringify({ token, input }));
    const binary = Array.from(bytes, (byte) => String.fromCharCode(byte)).join("");

    return btoa(binary).replace(/\+/g, "-").replace(/\//g, "_").replace(/=+$/, "");
}
