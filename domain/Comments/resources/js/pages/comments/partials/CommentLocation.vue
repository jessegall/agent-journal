<script setup lang="ts">
import Stack from "@components/layout/Stack.vue";
import { Link, router } from "@inertiajs/vue3";
import { onMounted, ref, watch } from "vue";
import type { RecordCommentLocation, TextCommentLocation } from "@generated/types/comments";
import Button from "@components/button/Button.vue";
import { useHostProp } from "@shared/hostProp";
import SwitchItem from "./SwitchItem.vue";
import CommentSource from "./CommentSource.vue";
import HintText from "@components/Text/HintText.vue";

/**
 * Where one comment leads: a whole-record comment opens its record and shows no text; a text comment shows the
 * version it was left on with its exact place marked. The record page reads it when asked, beside the record; a
 * refused or missing source says so and shows no text.
 */
const props = defineProps<{ target: string; commentId: string; found?: RecordCommentLocation | TextCommentLocation }>();

defineEmits<{ close: [] }>();

type Loaded =
    | { state: "loading" }
    | { state: "unavailable"; message: string }
    | { state: "found"; location: RecordCommentLocation | TextCommentLocation };

const loaded = ref<Loaded>({ state: "loading" });
const hostProp = useHostProp();

// The page answers the location it was asked for beside the record.
watch(
    () => props.found,
    (location) => {
        if (location !== undefined) {
            loaded.value = { state: "found", location };
        }
    },
);

onMounted(() => {
    router.reload({
        only: [hostProp],
        data: { commentLocation: props.commentId },
        onError: (errors) => {
            loaded.value = { state: "unavailable", message: Object.values(errors)[0] ?? "it could not be read" };
        },
    });
});
</script>

<template>
    <Stack aria-live="polite" as="section">
        <SwitchItem :item="loaded" by="state">
            <template #loading>
                <HintText>Opening the comment's place…</HintText>
            </template>
            <template #unavailable="{ item: unavailable }">
                <p class="text-small text-warn">
                    The place this comment points at is not available: {{ unavailable.message }}
                </p>
            </template>
            <template #found="{ item: found }">
                <SwitchItem :item="found.location" by="type">
                    <template #record="{ item: record }">
                        <component
                            :is="record.target.route ? Link : 'span'"
                            :href="record.target.route ?? undefined"
                            class="text-small underline"
                            >Open {{ record.target.label }}</component
                        >
                    </template>
                    <template #text="{ item: text }">
                        <CommentSource :location="text" />
                    </template>
                </SwitchItem>
            </template>
        </SwitchItem>
        <div>
            <Button @click="$emit('close')">Close</Button>
        </div>
    </Stack>
</template>
