// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { expect, it } from "vitest";
import PageActionButton from "@components/button/PageActionButton.vue";
import StartFailure from "./StartFailure.vue";

it("shows each process a start waits for with its button to stop it", () => {
    const stop = { label: "Stop" } as never;
    const holding = [{ line: "Waiting for Repair café booking page", stop }];
    const failure = { reason: "Waiting for it", output: null, actions: [], holding };
    const view = shallowMount(StartFailure, { props: { failure, withReason: true } });

    expect(view.text()).toContain("Waiting for Repair café booking page");
    expect(view.text()).not.toContain("Waiting for it");
    expect(view.findComponent(PageActionButton).props("action")).toStrictEqual(stop);
    view.unmount();
});
