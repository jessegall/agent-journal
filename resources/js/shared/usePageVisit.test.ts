// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";

type Visit = {
    id: string;
    only: string[];
    except: string[];
    reset: string[];
    method: string;
    preserveState: boolean;
    prefetch: boolean;
};
type Listener = (event: { detail: { visit: Visit } }) => void;

const listeners: Record<string, Listener> = {};

vi.mock("@inertiajs/vue3", () => ({
    router: {
        on: (name: string, listener: Listener) => {
            listeners[name] = listener;

            return () => undefined;
        },
    },
}));

const { usePageVisit } = await import("./usePageVisit");

function mountedVisit() {
    let visit = { value: false };

    mount(
        defineComponent({
            setup() {
                visit = usePageVisit();

                return () => h("div");
            },
        }),
    );

    return visit;
}

function tell(name: "start" | "finish", given: Partial<Visit> = {}): void {
    const visit = {
        id: "page",
        only: [],
        except: [],
        reset: [],
        method: "get",
        preserveState: false,
        prefetch: false,
        ...given,
    };

    listeners[name]!({ detail: { visit } });
}

describe("usePageVisit", () => {
    it("is under way from the start of a visit to another page until it ends", () => {
        const visit = mountedVisit();

        tell("start");
        expect(visit.value).toBe(true);

        tell("finish");
        expect(visit.value).toBe(false);
    });

    it("stays under way while a live update reloads a part of the shown page meanwhile", () => {
        const visit = mountedVisit();

        tell("start");
        tell("start", { id: "live", only: ["results"], preserveState: true });
        expect(visit.value).toBe(true);

        tell("finish", { id: "live", only: ["results"], preserveState: true });
        expect(visit.value).toBe(true);

        tell("finish");
        expect(visit.value).toBe(false);
    });

    it("leaves a partial reload, a prefetch and a visit that keeps the page's state out", () => {
        const visit = mountedVisit();

        tell("start", { only: ["results"] });
        tell("start", { prefetch: true });
        tell("start", { preserveState: true });

        expect(visit.value).toBe(false);
    });
});
