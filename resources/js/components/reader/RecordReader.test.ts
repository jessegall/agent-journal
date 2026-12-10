// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import RecordReader from "@components/reader/RecordReader.vue";

describe("RecordReader", () => {
    it("draws the record's title, fields, body and sections", () => {
        const view = mount(RecordReader, {
            props: {
                reader: {
                    title: "Task 7",
                    subtitle: "Fix the socket",
                    fields: [{ label: "Status", value: "open" }],
                    body: "The brief",
                    sections: [{ title: "Log", lines: [{ text: "Started", note: "10:00" }] }],
                },
            },
        });

        expect(view.get("h2").text()).toBe("Task 7");
        expect(view.get("dt").text()).toBe("Status");
        expect(view.get("dd").text()).toBe("open");
        expect(view.text()).toContain("The brief");
        expect(view.get("section h3").text()).toBe("Log");
        expect(view.get("li").text()).toBe("Started10:00");
    });

    it("leaves out the parts a record does not have", () => {
        const view = mount(RecordReader, { props: { reader: { title: "Rule 2", fields: [], sections: [] } } });

        expect(view.find("dl").exists()).toBe(false);
        expect(view.find("section").exists()).toBe(false);
    });
});
