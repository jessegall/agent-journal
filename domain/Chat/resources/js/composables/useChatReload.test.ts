// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h } from "vue";
import { describe, expect, it, vi } from "vitest";
import { provideChatReload, useChatReload } from "./useChatReload";

const { reload } = vi.hoisted(() => ({ reload: vi.fn() }));

vi.mock("@inertiajs/vue3", () => ({ router: { reload } }));

describe("chat reloads", () => {
    it("reads the tabs and scopes together, then reads the timeline and dock with their shared token", async () => {
        vi.useFakeTimers();

        const ChatReads = defineComponent({
            setup() {
                const read = useChatReload();

                read({ only: ["chatTabAgents"], data: { tabAgents: ["agent"] } });
                read({
                    only: ["chatScrollScopes"],
                    data: { registration: 1 },
                    onSuccess: () => {
                        read({ only: ["history"], reset: ["history"], data: { occurrence: "scope" } });
                        read({ only: ["dock"], reset: ["dock"], data: { occurrence: "scope" } });
                    },
                });

                return () => null;
            },
        });
        const chat = mount(defineComponent({
            setup() {
                provideChatReload();
                return () => h(ChatReads);
            },
        }));

        try {
            await vi.runAllTimersAsync();

            expect(reload).toHaveBeenCalledTimes(1);
            expect(reload.mock.calls[0][0]).toMatchObject({
                only: ["chatTabAgents", "chatScrollScopes"],
                data: { tabAgents: ["agent"], registration: 1 },
            });

            await reload.mock.calls[0][0].onSuccess({});
            await vi.runAllTimersAsync();

            expect(reload).toHaveBeenCalledTimes(2);
            expect(reload.mock.calls[1][0]).toMatchObject({
                only: ["history", "dock"],
                reset: ["history", "dock"],
                data: { occurrence: "scope" },
            });
        } finally {
            chat.unmount();
            vi.useRealTimers();
        }
    });
});
