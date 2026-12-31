import { HttpResponseError, type HttpRequestConfig, type HttpResponse } from "@inertiajs/core";
import type { PasswordQuestionData } from "@generated/types/core";
import { confirm } from "@/routes/password";
import { PASSWORD_HEADER, type PasswordPrompt } from "@shared/passwordPrompt";
import type { NextSend, RouterMiddleware } from "./routerMiddleware";

/** The status of an answer that waits for something first. */
const LOCKED = 423;

/**
 * Asks for the password when the journal answers that it needs it first. The answer that then comes is given to whoever
 * sent the request, so a page, a form or a button never knows there was a question.
 */
export class PasswordQuestionMiddleware implements RouterMiddleware {
    constructor(private readonly prompt: Pick<PasswordPrompt, "ask">) {}

    async send(request: HttpRequestConfig, next: NextSend): Promise<HttpResponse> {
        try {
            return await next(request);
        } catch (error) {
            const question = questionIn(error);

            if (question === null) throw error;

            return this.prompt.ask(question, request.signal, (password) =>
                next(confirming(request, question.id, password)),
            );
        }
    }
}

/** The request that brings the password, with the headers of the first one, as its answer goes to the same sender. */
function confirming({ headers, signal }: HttpRequestConfig, id: string, password: string): HttpRequestConfig {
    return { method: "post", url: confirm.url(), data: { id, password }, headers, signal };
}

function questionIn(error: unknown): PasswordQuestionData | null {
    if (!(error instanceof HttpResponseError)) return null;

    const { status, headers, data } = error.response;

    if (status !== LOCKED || headers[PASSWORD_HEADER] !== "needed") return null;

    return JSON.parse(String(data)) as PasswordQuestionData;
}
