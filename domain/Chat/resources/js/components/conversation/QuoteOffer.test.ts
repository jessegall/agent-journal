// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import QuoteOffer from "./QuoteOffer.vue";

let log: HTMLElement;
let view: VueWrapper;

function message(id: string, text: string): string {
    return `<article id="message-${id}" data-chat-message><div data-message-text>${text}</div><time>10:30</time></article>`;
}

async function choose(start: Node, from: number, end: Node, to: number): Promise<void> {
    const range = document.createRange();

    range.setStart(start, from);
    range.setEnd(end, to);
    window.getSelection()?.removeAllRanges();
    window.getSelection()?.addRange(range);
    document.dispatchEvent(new Event("selectionchange"));
    vi.runAllTimers();
    await nextTick();
}

function lettersOf(selector: string): Node {
    return log.querySelector(selector)!.firstChild!;
}

beforeEach(() => {
    vi.useFakeTimers();
    log = document.createElement("div");
    log.innerHTML = message("m1", "<p>Copy the files first.</p>") + message("m2", "<p>Then restart.</p>");
    document.body.append(log);
    view = mount(QuoteOffer, { props: { log }, attachTo: document.body });
});

afterEach(() => {
    view.unmount();
    log.remove();
    vi.useRealTimers();
});

it("quotes the chosen words of one message and lets go of them", async () => {
    await choose(lettersOf("#message-m1 p"), 5, lettersOf("#message-m1 p"), 14);
    await view.get("[data-quote-offer]").trigger("click");

    expect(view.emitted("quote")).toEqual([["m1", "the files"]]);
    expect(view.find("[data-quote-offer]").exists()).toBe(false);
    expect(window.getSelection()?.rangeCount).toBe(0);
});

it("gives the slot the chosen words of the author, but no quoted ones", async () => {
    view.unmount();
    view = mount(QuoteOffer, {
        props: { log },
        slots: {
            offers: `<template #offers="{ words, messageId }"><i data-offer>{{ messageId }}: {{ words }}</i></template>`,
        },
        attachTo: document.body,
    });

    await choose(lettersOf("#message-m1 p"), 5, lettersOf("#message-m1 p"), 14);
    expect(view.get("[data-offer]").text()).toBe("m1: the files");

    log.innerHTML = message("m3", "<blockquote>Quoted words</blockquote>");
    const quoted = lettersOf("#message-m3 blockquote");
    await choose(quoted, 0, quoted, 12);

    expect(view.find("[data-offer]").exists()).toBe(false);
});

it("offers nothing for words of two messages or beside the text of one", async () => {
    await choose(lettersOf("#message-m1 p"), 5, lettersOf("#message-m2 p"), 4);
    expect(view.find("[data-quote-offer]").exists()).toBe(false);

    await choose(lettersOf("#message-m1 time"), 0, lettersOf("#message-m1 time"), 5);
    expect(view.find("[data-quote-offer]").exists()).toBe(false);
});

it("takes a choice that ends at the start of what follows the text as one in the text", async () => {
    await choose(lettersOf("#message-m1 p"), 0, log.querySelector("#message-m1 time")!, 0);
    await view.get("[data-quote-offer]").trigger("click");

    expect(view.emitted("quote")).toEqual([["m1", "Copy the files first."]]);
});
