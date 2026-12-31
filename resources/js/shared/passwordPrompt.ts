import { progress } from "@inertiajs/vue3";
import { HttpCancelledError, HttpNetworkError, HttpResponseError, type HttpResponse } from "@inertiajs/core";
import { shallowRef } from "vue";
import type { PasswordQuestionData } from "@generated/types/core";
import { showToast } from "./toasts";
import { translate } from "./translate";

/** The header of the journal on an answer about the password, in place of the answer of the action. */
export const PASSWORD_HEADER = "journal-password";

/** The status of a request that waited too long. */
const GONE = 410;

/** The status of a password that is wrong, or typed too often. */
const UNPROCESSABLE = 422;

/** The question the dialog shows: its words, what is wrong with the last try, and whether one is on its way. */
export interface ShownPasswordQuestion {
    question: PasswordQuestionData;
    refusal: string | null;
    isSending: boolean;
}

type SendPassword = (password: string) => Promise<HttpResponse>;

interface WaitingRequest {
    send: SendPassword;
    resolve: (response: HttpResponse) => void;
    reject: (error: unknown) => void;
}

/**
 * Puts the journal's questions for the password to the user, one at a time. A request whose question is closed, or that
 * waited too long, ends as a cancelled one, which leaves the page as it was.
 */
export class PasswordPrompt {
    /** The question on screen; none while nothing waits. */
    readonly shown = shallowRef<ShownPasswordQuestion | null>(null);

    private waiting: WaitingRequest | null = null;
    private last: Promise<unknown> = Promise.resolve();

    /**
     * Asks the question once those before it are answered, and gives the answer of the action.
     */
    ask(question: PasswordQuestionData, signal: AbortSignal | undefined, send: SendPassword): Promise<HttpResponse> {
        const answer = this.last.then(() => this.open(question, signal, send));

        this.last = answer.catch(() => undefined);

        return answer;
    }

    /**
     * Sends the password for the question on screen.
     */
    async confirm(password: string): Promise<void> {
        const { waiting } = this;
        const shown = this.shown.value;

        if (waiting === null || shown === null || shown.isSending) return;

        this.shown.value = { ...shown, refusal: null, isSending: true };

        try {
            waiting.resolve(await waiting.send(password));
        } catch (error) {
            this.settle(waiting, shown, error);
        }
    }

    /**
     * Closes the question without the password. One whose password is on its way stays, as the action may run by then.
     */
    cancel(): void {
        if (!this.shown.value?.isSending) this.end();
    }

    private end(): void {
        this.waiting?.reject(new HttpCancelledError());
    }

    private settle(waiting: WaitingRequest, shown: ShownPasswordQuestion, error: unknown): void {
        // Another visit took the place of this one while the password was on its way.
        if (this.waiting !== waiting) return;

        const refusal = refusalIn(error);

        if (refusal === null) waiting.reject(endOf(error));
        else this.shown.value = { ...shown, refusal, isSending: false };
    }

    private async open(
        question: PasswordQuestionData,
        signal: AbortSignal | undefined,
        send: SendPassword,
    ): Promise<HttpResponse> {
        if (signal?.aborted) throw new HttpCancelledError();

        const end = (): void => this.end();

        progress.hide();
        signal?.addEventListener("abort", end);

        try {
            return await new Promise<HttpResponse>((resolve, reject) => {
                this.waiting = { send, resolve, reject };
                this.shown.value = { question, refusal: null, isSending: false };
            });
        } finally {
            signal?.removeEventListener("abort", end);
            progress.reveal();
            this.waiting = null;
            this.shown.value = null;
        }
    }
}

/** What is wrong with the password, for the user to try again; none when the question is over. */
function refusalIn(error: unknown): string | null {
    if (error instanceof HttpNetworkError) return translate("core.frontend.framework.failed_presses.not_reached");
    if (!isAboutPassword(error) || error.response.status !== UNPROCESSABLE) return null;

    return bodyOf(error).errors?.password?.[0] ?? null;
}

/** How the request that waited ends: with the answer of the action, or as cancelled when the action never ran. */
function endOf(error: unknown): unknown {
    if (!isAboutPassword(error)) return error;

    const reason = error.response.status === GONE ? bodyOf(error).message : undefined;

    showToast(reason ?? translate("core.frontend.framework.pageless_answers.not_opened"), "danger");

    return new HttpCancelledError();
}

function isAboutPassword(error: unknown): error is HttpResponseError {
    return error instanceof HttpResponseError && error.response.headers[PASSWORD_HEADER] === "refused";
}

function bodyOf({ response }: HttpResponseError): { message?: string; errors?: { password?: string[] } } {
    try {
        return JSON.parse(String(response.data));
    } catch {
        return {};
    }
}

/** The one prompt of this tab, which its dialog shows. */
export const passwordPrompt = new PasswordPrompt();
