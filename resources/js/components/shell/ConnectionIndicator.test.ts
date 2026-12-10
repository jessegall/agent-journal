// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { ref } from "vue";
import { shell } from "@shared/testing/shellTesting";

const isLost = ref(false);
const retry = vi.fn();

vi.mock("@/composables/useLiveConnection", () => ({ useLiveConnection: () => ({ isLost, retry }) }));

const { default: ConnectionIndicator } = await import("./ConnectionIndicator.vue");

describe("ConnectionIndicator", () => {
    it("shows nothing while the connection holds and the shell's text and a retry when it is lost", async () => {
        const view = mount(ConnectionIndicator, { props: { shell } });
        expect(view.find("[data-connection-lost]").exists()).toBe(false);

        isLost.value = true;
        await view.vm.$nextTick();
        expect(view.get("[data-connection-lost]").text()).toContain(shell.reconnecting);

        await view.get("button").trigger("click");
        expect(retry).toHaveBeenCalledOnce();
        expect(view.get("button").text()).toBe(shell.retry);
    });
});
