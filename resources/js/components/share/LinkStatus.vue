<script setup lang="ts">
import { computed, watch } from "vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { translate } from "@shared/translate";
import { useEndLink, type SharedLinkShown } from "@shared/useEndLink";
import OpenLink from "./OpenLink.vue";

/**
 * The link an artifact has: what it shows, where, until when and whether it opens now, with the way to end it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    sharing: {
        link: SharedLinkShown | null;
        generation: number;
        limitResetsAt?: string | null;
        isEndedByUpdate?: boolean;
    };
    endHref: string;
    answer: string;
    endBody?: Record<string, string>;
}>();

const emit = defineEmits<{
    changed: [];
}>();

// ----------[ Composables ]----------

const { status, end } = useEndLink(
    () => props.endHref,
    () => props.sharing.generation,
    () => props.sharing.link !== null,
    { answer: props.answer, body: props.endBody },
);

// ----------[ Computed ]----------

const absence = computed(() => {
    if (status.value === "ended") return "ended";

    return props.sharing.isEndedByUpdate ? "update" : "none";
});

// ----------[ Watchers ]----------

watch(status, (current) => {
    if (current === "ended" || current === "changed") emit("changed");
});
</script>

<template>
    <div class="flex flex-col gap-1" data-link-status>
        <template v-if="sharing.link">
            <OpenLink
                :link="sharing.link"
                :limit-resets-at="sharing.limitResetsAt ?? null"
                :is-ending="status === 'ending'"
                @end="end"
            />
        </template>
        <template v-else>
            <SwitchCase :value="absence">
                <template #ended>
                    <p class="m-0 text-text-2" data-link-ended>{{ translate("core.frontend.share.link.ended") }}</p>
                </template>
                <template #update>
                    <p class="m-0 text-text-2" data-link-ended-by-update>
                        {{ translate("core.frontend.share.link.ended_by_update") }}
                    </p>
                </template>
            </SwitchCase>
        </template>
        <SwitchCase :value="status">
            <template #unconfirmed>
                <p class="m-0 text-tone-warn" role="status" data-link-unconfirmed>
                    {{ translate("core.frontend.share.link.end_unconfirmed") }}
                </p>
            </template>
            <template #signed_out>
                <p class="m-0 text-danger" role="alert" data-link-not-ended>
                    {{ translate("core.frontend.share.link.not_ended") }}
                </p>
            </template>
            <template #changed>
                <p class="m-0 text-tone-warn" role="status" data-link-changed>
                    {{ translate("core.frontend.share.link.changed") }}
                </p>
            </template>
        </SwitchCase>
    </div>
</template>
