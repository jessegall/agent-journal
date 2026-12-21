<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import ReaderSettingSelect from "@components/reader/ReaderSettingSelect.vue";
import type { AccountSettingsData } from "@generated/types/agents";
import AccountNameField from "../account/AccountNameField.vue";

/**
 * The settings of an account: its name, who may use it, and signing in again or removing it. Each choice is saved at once.
 */

// ----------[ Setup ]----------

defineProps<{
    content?: AccountSettingsData;
}>();
</script>

<template>
    <OpenedDialog :title="content?.title" :close-label="content?.closeLabel">
        <template v-if="content">
            <div class="flex flex-col gap-4 px-4 py-4" data-account-settings>
                <AccountNameField :name="content.title" :href="content.renameUrl" />
                <div class="flex flex-col gap-1">
                    <div v-if="content.everyone" class="-mx-2 flex flex-col gap-1">
                        <ReaderSettingSelect :setting="content.everyone" data-account-everyone />
                        <template v-if="!content.isForEveryone">
                            <ReaderSettingSelect
                                v-for="person in content.people"
                                :key="person.title"
                                :setting="person"
                                data-account-person
                            />
                        </template>
                    </div>
                    <p class="m-0 text-small text-text-3">{{ content.line }}</p>
                </div>
            </div>
        </template>
        <template #actions>
            <PageActionButton v-for="action in content?.actions" :key="action.label" :action="action" />
        </template>
    </OpenedDialog>
</template>
