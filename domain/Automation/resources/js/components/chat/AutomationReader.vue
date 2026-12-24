<script setup lang="ts">
import { ref, watch } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import Reader from "@components/reader/Reader.vue";
import RecordHeader from "@components/reader/RecordHeader.vue";
import type { ChatAutomationReaderData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import AutomationEditor from "./AutomationEditor.vue";
import AutomationRow from "./AutomationRow.vue";

/** An automation of a chat opened from the journal-wide list. */

// ----------[ Setup ]----------

const props = defineProps<{
    automationReader: ChatAutomationReaderData;
}>();

defineOptions({ inheritAttrs: false });

// ----------[ State ]----------

const isEditing = ref(false);

// ----------[ Watchers ]----------

watch(
    () => props.automationReader.automation.id,
    () => {
        isEditing.value = false;
    },
);
</script>

<template>
    <Reader>
        <template #header>
            <RecordHeader
                :title="automationReader.automation.title"
                :meta="automationReader.readerLabel"
                title-on-page="seen"
            >
                <PageActionButton :action="automationReader.openChat" size="touch" />
                <Menu v-if="automationReader.automations.canChange" :label="automationReader.menuLabel">
                    <MenuItem data-automation-edit @click="isEditing = true">
                        {{ translate("core.frontend.words.edit") }}
                    </MenuItem>
                    <PageActionMenuItem :action="automationReader.automation.delete" />
                </Menu>
            </RecordHeader>
        </template>
        <article class="mx-auto w-full max-w-3xl px-3 py-5 @xl:px-8" data-automation-reader>
            <h1 class="mx-4 my-0 wrap-anywhere text-title font-semibold">{{ automationReader.automation.title }}</h1>
            <p class="mx-4 mt-2 mb-4 text-small text-text-3">
                {{ automationReader.chat }} · {{ automationReader.maker }}
            </p>
            <AutomationEditor
                v-if="isEditing"
                :key="automationReader.automation.id"
                :automations="automationReader.automations"
                :automation="automationReader.automation"
                :only="['automationReader', 'results', 'errors']"
                @done="isEditing = false"
            />
            <ul v-else class="m-0 list-none p-0">
                <AutomationRow
                    :key="automationReader.automation.id"
                    :automation="automationReader.automation"
                    :can-change="automationReader.automations.canChange"
                    :is-open="true"
                    in-reader
                    @edit="isEditing = true"
                />
            </ul>
        </article>
    </Reader>
</template>
