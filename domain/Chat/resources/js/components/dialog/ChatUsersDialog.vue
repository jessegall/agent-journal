<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import ReaderSettingSelect from "@components/reader/ReaderSettingSelect.vue";
import type { ChatUsersData } from "@generated/types/chat";
import { translate } from "@shared/translate";

/**
 * Who a chat is shared with: each other user with the choice of what they may do in it, and below them what its agents
 * work with there.
 */

// ----------[ Setup ]----------

defineProps<{
    content?: ChatUsersData;
}>();
</script>

<template>
    <OpenedDialog body-height="short" :title="content?.title" :close-label="content?.closeLabel" data-chat-users>
        <template v-if="content">
            <p class="m-0 px-4 pt-4 text-small text-text-2">{{ content.line }}</p>
            <div class="flex flex-col gap-1 px-4 py-4">
                <template v-for="user in content.users" :key="user.title">
                    <ReaderSettingSelect :setting="user" data-chat-user />
                </template>
            </div>
            <template v-if="content.accesses.length > 0">
                <section class="px-4 pb-4" data-chat-accesses>
                    <h3 class="m-0 text-small font-normal text-text-3">
                        {{ translate("chat.frontend.users.accesses") }}
                    </h3>
                    <ul class="m-0 list-none p-0">
                        <template v-for="access in content.accesses" :key="access.title">
                            <li class="flex items-center gap-3 border-b border-line py-2" data-chat-access>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-field text-text">{{ access.title }}</span>
                                    <span class="block truncate text-small text-text-3">{{ access.line }}</span>
                                </span>
                                <template v-if="access.action">
                                    <PageActionButton :action="access.action" />
                                </template>
                            </li>
                        </template>
                    </ul>
                </section>
            </template>
        </template>
    </OpenedDialog>
</template>
