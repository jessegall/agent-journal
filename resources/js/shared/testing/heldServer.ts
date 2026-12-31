import { createApp, h, nextTick } from "vue";
import { createInertiaApp, http, router } from "@inertiajs/vue3";
import { HttpCancelledError, HttpResponseError, type HttpRequestConfig, type HttpResponse } from "@inertiajs/core";
import { useRouterMiddleware, type RouterMiddleware } from "@/framework/routerMiddleware";

type Json = Record<string, unknown>;

/** A request that waits until the test answers it. */
export interface HeldRequest {
    path: string;
    only: string;
    isCancelled: boolean;
    sent: unknown;
    answer: (page: Json) => Promise<void>;
    refuse: (status: number, headers: Record<string, string>, data: Json) => Promise<void>;
}

/** The journal in a test: what it asked of the server so far, and the way to end it. */
export interface HeldServer {
    requests: HeldRequest[];
    stop: () => void;
}

/**
 * Starts Inertia's own router on the page, with a server that answers only when the test lets it.
 */
export async function holdServer(page: Json, middlewares: readonly RouterMiddleware[]): Promise<HeldServer> {
    const requests: HeldRequest[] = [];

    document.body.innerHTML = '<div id="app"></div>';

    http.setClient({ request: (config) => hold(config, requests) });

    const unwrap = useRouterMiddleware(middlewares);
    let unmount = (): void => undefined;

    await createInertiaApp({
        page: page as never,
        resolve: () => ({ render: () => h("main") }) as never,
        setup: ({ el, App: Root, props, plugin }) => {
            const app = createApp({ render: () => h(Root, props) }).use(plugin);

            app.mount(el as Element);
            unmount = () => app.unmount();
        },
    });
    await settle();

    return {
        requests,
        stop: () => {
            router.cancelAll();
            unwrap();
            unmount();
        },
    };
}

/** Lets everything run that waits for nothing but its turn. */
export async function settle(): Promise<void> {
    for (let turn = 0; turn < 12; turn++) {
        await nextTick();
        await new Promise((resolve) => setTimeout(resolve, 0));
    }
}

function hold(config: HttpRequestConfig, requests: HeldRequest[]): Promise<HttpResponse> {
    return new Promise((resolve, refuse) => {
        const url = new URL(config.url, window.location.origin);
        const headers = config.headers as Record<string, string>;

        const request: HeldRequest = {
            path: url.pathname + url.search,
            only: headers["X-Inertia-Partial-Data"] ?? "",
            isCancelled: false,
            sent: config.data,
            answer: async (page) => {
                resolve({ status: 200, data: JSON.stringify(page), headers: { "x-inertia": "true" } });
                await settle();
            },
            refuse: async (status, answered, data) => {
                const response = { status, data: JSON.stringify(data), headers: answered };

                refuse(new HttpResponseError(`Answered ${status}`, response, config.url));
                await settle();
            },
        };

        config.signal?.addEventListener("abort", () => {
            request.isCancelled = true;
            refuse(new HttpCancelledError("Cancelled", config.url));
        });

        requests.push(request);
    });
}
