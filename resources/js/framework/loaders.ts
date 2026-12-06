import type { FormDataConvertible } from "@inertiajs/core";
import { router } from "@inertiajs/vue3";

/**
 * Names a page prop and the input and result of one optional read.
 */
export type Loader<I, O> = { readonly replyKey: string; readonly input?: I; readonly answer?: O };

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

export function load<I extends Record<string, FormDataConvertible>, O>(loader: Loader<I, O>, input: I): Promise<LoaderReply<O>> {
    const token = crypto.randomUUID();
    const path = `${loader.replyKey}.${token}`;

    return new Promise((resolve, refuse) => {
        let settled = false;
        const fail = (failure: Error) => {
            settled = true;
            refuse(failure);
        };

        router.reload({
            only: [path],
            data: { panelRead: token, panelInput: input },
            preserveUrl: true,
            preserveErrors: true,
            onSuccess: (page) => {
                const props = page.props[loader.replyKey];
                const reply = isReplyObject(props) ? props[token] : undefined;
                const outcome = outcomeOf<O>(reply, token);
                settled = true;
                router.replaceProp(path, undefined);

                if (outcome instanceof LoaderFailed) refuse(outcome);
                else resolve(outcome);
            },
            onHttpException: (response) => {
                fail(new LoaderFailed(response.status));

                return false;
            },
            onNetworkError: () => {
                fail(new LoaderFailed(null));

                return false;
            },
            onCancel: () => fail(new LoaderCancelled()),
            onFinish: () => {
                if (!settled) fail(new LoaderCancelled());
            },
        });
    });
}

function isReplyObject(reply: unknown): reply is Record<string, unknown> {
    return typeof reply === "object" && reply !== null && !Array.isArray(reply);
}

/** What a reply settles its read with: none at all is unavailable, one for another read is invalid. */
function outcomeOf<O>(reply: unknown, token: string): LoaderReply<O> | LoaderReplyInvalid {
    if (reply === undefined) {
        return { status: "unavailable" };
    }

    return hasToken(reply, token) ? decodeReply<O>(reply) : new LoaderReplyInvalid();
}

function hasToken(reply: unknown, token: string): reply is Record<string, unknown> {
    return isReplyObject(reply) && reply.token === token;
}

/** Validates the optional prop reply before giving it to its panel. */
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
