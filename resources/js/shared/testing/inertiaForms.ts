import { reactive } from "vue";

/** The visit options a form submission is given, with the callbacks a test calls to settle it. */
export type SubmitOptions = Record<string, unknown> & {
    only?: string[];
    headers?: Record<string, string>;
    onSuccess?: (page: { flash: Record<string, unknown> }) => void;
    onError?: (errors: Record<string, string>) => void;
    onNetworkError?: () => boolean;
    onHttpException?: (response: { status: number }) => boolean;
    onCancel?: () => void;
    onFinish?: () => void;
};

/** One form submission a test's stand-in form kept: where it went, what it sent and how. */
export type SubmittedForm = { url: string; method: string; data: Record<string, unknown>; options: SubmitOptions };

type SubmitForm = (route: { url: string; method: string }, options?: SubmitOptions) => void;

/**
 * Stands in for Inertia's useForm: each submission is kept in `submitted`, with the data its transform gives, and is
 * settled by the test through the callbacks in its options.
 */
export function standInForm(submitted: SubmittedForm[]) {
    return (initial: Record<string, unknown> = {}) => {
        let payload = (): Record<string, unknown> => ({ ...initial });
        const form: Record<string, unknown> & { errors: Record<string, string>; submit: SubmitForm } = reactive({
            ...initial,
            errors: {} as Record<string, string>,
            processing: false,
            clearErrors: () => form,
            dontRemember: () => form,
            setError: (field: string, message: string) => {
                form.errors[field] = message;

                return form;
            },
            reset: () => form,
            transform: (read: () => Record<string, unknown>) => {
                payload = read;

                return form;
            },
            submit: (route: { url: string; method: string }, options: SubmitOptions = {}) => {
                submitted.push({ url: route.url, method: route.method, data: payload(), options });
            },
            post: (url: string, options: SubmitOptions = {}) => form.submit({ url, method: "post" }, options),
        });

        return form;
    };
}

/** The request options a stand-in request is given, with the callback a refused request calls. */
export type RequestOptions = Record<string, unknown> & { onHttpException?: (response: { status: number }) => unknown };

/**
 * Stands in for Inertia's useHttp: each request answers what `reply` gives for its address, the data its transform
 * gives and its options, so a test reads what was asked and settles it.
 */
export function standInHttp(reply: (url: string, data: unknown, options: RequestOptions) => unknown = () => null) {
    return () => {
        let payload = (): unknown => ({});
        const http = {
            transform: (read: () => unknown) => {
                payload = read;

                return http;
            },
            cancel: () => undefined,
            get: async (url: string, options: RequestOptions = {}) => reply(url, payload(), options),
            post: async (url: string, options: RequestOptions = {}) => reply(url, payload(), options),
        };

        return http;
    };
}
