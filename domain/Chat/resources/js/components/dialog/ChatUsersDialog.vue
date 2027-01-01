<script setup lang="ts">
import { computed, ref, useTemplateRef } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import ShareWays from "@components/dialog/ShareWays.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import ReaderSettingSelect from "@components/reader/ReaderSettingSelect.vue";
import type { ChatUsersData } from "@generated/types/chat";
import { provideStepFooter } from "@shared/stepFooter";
import { translate } from "@shared/translate";
import ChatAccessLines from "./ChatAccessLines.vue";

/**
 * How a chat is shared: with each other user, with the choice of what they may do in it and below them what its agents
 * work with there, or the second way another domain offers.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content?: ChatUsersData;
}>();

const BACK = translate("core.frontend.words.back");

// ----------[ State ]----------

const way = ref<"users" | "section" | null>(null);
const footer = useTemplateRef<HTMLElement>("footer");

// ----------[ Computed ]----------

const section = computed(() => props.content?.section);
const shownWay = computed(() => (section.value ? way.value : "users"));

const ways = computed(() => {
    const own = section.value;

    if (!own) return [];

    return [
        {
            key: "users",
            icon: "users" as const,
            label: translate("chat.frontend.share.users"),
            line: translate("chat.frontend.share.users_line"),
        },
        { key: "section", icon: own.icon, label: own.label, line: own.line },
    ];
});

// ----------[ Lifecycle ]----------

provideStepFooter(
    footer,
    computed(() => shownWay.value ?? "ways"),
);
</script>

<template>
    <OpenedDialog body-height="short" :title="content?.title" :close-label="content?.closeLabel" data-chat-users>
        <template v-if="content">
            <template v-if="section && shownWay === null">
                <ShareWays :ways="ways" @choose="(key) => (way = key === 'users' ? 'users' : 'section')" />
            </template>
            <template v-if="section && shownWay === 'section'">
                <PageComponent :named="section.component" :content="section.content" />
            </template>
            <template v-if="shownWay === 'users'">
                <p class="m-0 px-4 pt-4 text-small text-text-2">{{ content.line }}</p>
                <div class="flex flex-col gap-1 px-4 py-4">
                    <template v-for="user in content.users" :key="user.title">
                        <ReaderSettingSelect :setting="user" data-chat-user />
                    </template>
                </div>
                <template v-if="content.accesses.length > 0">
                    <ChatAccessLines :accesses="content.accesses" />
                </template>
            </template>
        </template>
        <template v-if="section && shownWay !== null" #secondary>
            <GhostButton data-share-back @click="way = null">{{ BACK }}</GhostButton>
        </template>
        <template #actions>
            <div ref="footer" class="flex min-h-8 flex-1 items-center justify-end gap-2" data-step-footer></div>
        </template>
    </OpenedDialog>
</template>
