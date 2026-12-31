<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import Icon from "@components/icon/Icon.vue";
import type { ExtensionLookData } from "@/generated/types/core";

/**
 * What a version of an extension does and what it changes in the journal, each in a list of its own.
 */

// ----------[ Setup ]----------

defineProps<{
    look: Pick<ExtensionLookData, "does" | "doesTitle" | "changes" | "changesTitle">;
}>();
</script>

<template>
    <template v-if="look.does.length">
        <TitledSection :title="look.doesTitle" :level="3" data-extension-does>
            <ul class="m-0 flex list-inside list-disc flex-col gap-1 text-body text-text">
                <template v-for="line in look.does" :key="line">
                    <li>{{ line }}</li>
                </template>
            </ul>
        </TitledSection>
    </template>
    <template v-if="look.changes.length">
        <TitledSection :title="look.changesTitle" :level="3" data-extension-changes>
            <ul class="m-0 flex list-none flex-col gap-1 p-0 text-body text-text">
                <template v-for="change in look.changes" :key="change">
                    <li class="flex items-center gap-2">
                        <Icon name="plus" :size="12" class="flex-none text-text-3" />
                        {{ change }}
                    </li>
                </template>
            </ul>
        </TitledSection>
    </template>
</template>
