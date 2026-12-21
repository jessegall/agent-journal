<script setup lang="ts">
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import ReaderSettingSelect from "@components/reader/ReaderSettingSelect.vue";
import type { AccountPeopleData } from "@generated/types/agents";

/**
 * Who may use an account: everyone, or each other user its owner chooses.
 */

// ----------[ Setup ]----------

defineProps<{
    content?: AccountPeopleData;
}>();
</script>

<template>
    <OpenedDialog body-height="short" :title="content?.title" :close-label="content?.closeLabel" data-account-people>
        <template v-if="content">
            <p class="m-0 px-4 pt-4 text-small text-text-2">{{ content.line }}</p>
            <div class="flex flex-col gap-1 px-4 py-4">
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
        </template>
    </OpenedDialog>
</template>
