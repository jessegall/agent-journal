// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { reactive } from "vue";

type Options = { headers: Record<string, string>; onNetworkError: () => boolean };

const posts: Array<{ data: Record<string, string>; options: Options }> = [];

vi.mock("@inertiajs/vue3", () => ({
    useHttp: () => ({ get: vi.fn().mockResolvedValue(null) }),
    useForm: () => {
        let payload = () => ({});
        const form = reactive({
            errors: {},
            processing: false,
            clearErrors: () => form,
            setError: () => form,
            transform: (read: () => object) => {
                payload = read;
                return form;
            },
            submit: (_route: unknown, options: Options) => posts.push({ data: payload() as Record<string, string>, options }),
        });

        return form;
    },
}));
vi.mock("@shared/useRecordQuery", () => ({ useRecordQuery: () => vi.fn() }));
vi.mock("@shared/hostKey", () => ({ useHostKey: () => "pane" }));
vi.mock("@generated/routes/plans", () => ({
    cancelPlan: { url: ({ plan }: { plan: string }) => `/plans/${plan}/cancel` },
    finishPlan: { url: ({ plan }: { plan: string }) => `/plans/${plan}/finish` },
}));
vi.mock("@generated/routes/writes", () => ({ receipt: { url: (key: string) => `/writes/${key}` } }));

const { default: PlanEndDialog } = await import("./PlanEndDialog.vue");

function buttonNamed(wrapper: ReturnType<typeof mount>, name: string) {
    const button = wrapper.findAll("button").find((candidate) => candidate.text() === name);
    if (button === undefined) throw new Error(`No button named ${name}`);

    return button;
}

describe("the plan end dialog", () => {
    it("sends the first text again under its first key after an unknown outcome, even when the text was edited", async () => {
        posts.length = 0;
        const wrapper = mount(PlanEndDialog, {
            props: { change: "cancel", number: "12", revision: 3, state: "started" },
            global: { stubs: { teleport: true } },
        });

        await wrapper.find("textarea").setValue("Out of scope");
        await buttonNamed(wrapper, "Cancel plan").trigger("click");
        posts[0].options.onNetworkError();
        await flushPromises();
        await wrapper.find("textarea").setValue("Edited after the lost answer");
        await buttonNamed(wrapper, "Send again").trigger("click");
        await flushPromises();

        expect(posts).toHaveLength(2);
        expect(posts[1].data.text).toBe("Out of scope");
        expect(posts[1].options.headers["Idempotency-Key"]).toBe(posts[0].options.headers["Idempotency-Key"]);
    });
});
