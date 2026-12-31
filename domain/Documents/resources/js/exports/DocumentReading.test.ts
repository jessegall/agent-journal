// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import RecordReader from "@components/reader/RecordReader.vue";
import type { RecordReaderData } from "@generated/types/core";
import DocumentReading from "./DocumentReading.vue";

const RECORD = { title: "Opening hours" } as RecordReaderData;

describe("DocumentReading", () => {
    it("draws the document with the reader of records", () => {
        const view = mount(DocumentReading, { props: { record: RECORD }, shallow: true });

        expect(view.getComponent(RecordReader).props("reader")).toEqual(RECORD);
    });

    it("draws nothing without a document", () => {
        const view = mount(DocumentReading, { shallow: true });

        expect(view.findComponent(RecordReader).exists()).toBe(false);
    });
});
