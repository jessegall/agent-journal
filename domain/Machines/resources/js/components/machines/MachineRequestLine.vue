<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import CodeGrid from "@components/display/CodeGrid.vue";
import SettingsContent from "@components/settings/SettingsContent.vue";
import type { MachineLinesData } from "@generated/types/machines";
import { translate } from "@shared/translate";

/** Shows the words and approval action for a machine request. */

// ----------[ Setup ]----------

defineProps<{
    request: NonNullable<MachineLinesData["request"]>;
}>();
</script>

<template>
    <SettingsContent>
        <div class="flex flex-col items-start gap-2 text-field *:m-0">
            <template v-if="request.name">
                <p class="text-body font-medium">{{ request.name }}</p>
            </template>
            <p class="text-text-3">{{ request.allowed }}</p>
            <template v-if="request.from">
                <p class="text-text-3">{{ translate("machines.frontend.from", { address: request.from }) }}</p>
            </template>
            <p>{{ translate("machines.frontend.compare") }}</p>
            <CodeGrid :codes="request.words" />
            <PageActionButton :action="request.approve" is-primary />
        </div>
    </SettingsContent>
</template>
