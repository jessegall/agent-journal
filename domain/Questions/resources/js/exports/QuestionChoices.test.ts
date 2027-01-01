// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import QuestionChoices from "../../../../../tests/Fixtures/Packages/test-extension/resources/js/components/notes/ExampleChoices.vue";

it("lets an extension choose an answer", async () => {
    const choices = mount(QuestionChoices, {
        props: {
            label: "Choose a season",
            choices: [
                { label: "Winter", note: "Cold" },
                { label: "Summer", note: "Warm" },
            ],
            takesSeveral: false,
            modelValue: [],
        },
    });

    await choices.get('[data-question-choice="Winter"] input').setValue();
    expect(choices.emitted("update:modelValue")?.[0]).toEqual([["Winter"]]);
});
