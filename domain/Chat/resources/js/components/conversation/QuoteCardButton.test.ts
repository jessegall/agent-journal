// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { computed } from "vue";
import { describe, expect, it, vi } from "vitest";
import { mayWriteInChat, quoteInChat } from "../../chatWriting";
import QuoteCardButton from "./QuoteCardButton.vue";

const card = { quote: "Document: Stock list · document:01A", subject: "Stock list" };

function mountIn(chat: { quote?: (text: string) => void; mayWrite?: boolean }) {
    return mount(QuoteCardButton, {
        props: card,
        global: {
            provide: {
                ...(chat.quote ? { [quoteInChat as symbol]: chat.quote } : {}),
                [mayWriteInChat as symbol]: computed(() => chat.mayWrite ?? true),
            },
        },
    });
}

describe("the reply button of a card", () => {
    it("quotes the card in the message box of the chat", async () => {
        const quote = vi.fn();

        await mountIn({ quote }).get("[data-quote-card]").trigger("click");

        expect(quote).toHaveBeenCalledWith(card.quote);
    });

    it("is not there outside a chat, and not for who only reads along", () => {
        expect(mountIn({}).find("[data-quote-card]").exists()).toBe(false);
        expect(mountIn({ quote: vi.fn(), mayWrite: false }).find("[data-quote-card]").exists()).toBe(false);
    });
});
