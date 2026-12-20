// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, test } from "vitest";
import ChatAgentText from "./ChatAgentText.vue";

function lineOf(text: ReturnType<typeof mount>): Element {
    return text.get("[data-chat-thought]").element;
}

test("a thought that goes on grows in its line, and a new thought gets a new line", async () => {
    const text = mount(ChatAgentText, {
        props: { label: "Thinking", thought: "I read", reply: [] },
        global: { stubs: { transition: true } },
    });
    const line = lineOf(text);

    await text.setProps({ thought: "I read the file." });

    expect(lineOf(text)).toBe(line);
    expect(line.textContent).toBe("I read the file.");

    await text.setProps({ thought: "The test fails." });

    expect(lineOf(text)).not.toBe(line);
    expect(lineOf(text).textContent).toBe("The test fails.");
});
