<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { useGuidedCreation } from "@/components/creation/guidedCreation";
import Button from "./Button.vue";
import CreationChoices from "./CreationChoices.vue";

/**
 * A list's New button that opens the page where a record is written. When an agent can draft the record, its menu also
 * offers that: the agent asks a few questions and the page opens with what it drafted.
 */
const props = withDefaults(
    defineProps<{
        label: string;
        href: string;
        noun?: string;
        plainWay?: string;
        guidedWay?: string;
    }>(),
    { noun: undefined, plainWay: "Write it yourself", guidedWay: "Write it with an agent" },
);
const { ask } = useGuidedCreation();

function openPlain(): void {
    router.visit(props.href);
}

function startGuided(): void {
    if (props.noun === undefined) return;
    ask({
        noun: props.noun,
        onDraft: (draft) => router.get(props.href, { ...draft.fields, draftedBy: draft.agent }),
    });
}
</script>

<template>
    <template v-if="noun">
        <CreationChoices
            :label="label"
            :menu-label="label"
            :noun="noun"
            :plain-way="plainWay"
            :guided-way="guidedWay"
            @plain="openPlain"
            @guided="startGuided"
        />
    </template>
    <template v-else>
        <Button :href="href" variant="primary" size="small">{{ label }}</Button>
    </template>
</template>
