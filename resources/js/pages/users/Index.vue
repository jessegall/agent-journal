<script setup lang="ts">
import { computed, ref, watch } from "vue";
import PageHeader from "@components/reader/PageHeader.vue";
import { translate } from "@shared/translate";
import { useDialog, type OpenedDialog } from "@shared/useDialog";
import type { UsersPage } from "@/generated/types/core";
import JoinedUsers from "./partials/JoinedUsers.vue";
import UsersOpening from "./partials/UsersOpening.vue";
import WaitingUser from "./partials/WaitingUser.vue";

/**
 * Who can sign in to the journal: first those who still have to join, with their link, then a card for each user. The
 * only user finds an invitation to add someone beside their own card.
 */

// ----------[ Setup ]----------

const props = defineProps<UsersPage>();

const MARK_MILLISECONDS = 1500;

// ----------[ State ]----------

const markedId = ref<string>();

// ----------[ Composables ]----------

const { opened, open } = useDialog();

// ----------[ Computed ]----------

const waiting = computed(() => props.users.users.filter((user) => !user.joinedOn));
const joined = computed(() => props.users.users.filter((user) => user.joinedOn));
const isAlone = computed(() => props.users.users.length === 1);

// ----------[ Watchers ]----------

watch(opened, markAdded);

// ----------[ Methods ]----------

function addUser(): void {
    open(props.users.addDialog, { title: translate("core.frontend.users.add") });
}

function markAdded(now: OpenedDialog | null, before: OpenedDialog | null): void {
    if (now !== null || !before?.reference.recordId) return;

    markedId.value = before.reference.recordId;
    window.setTimeout(() => (markedId.value = undefined), MARK_MILLISECONDS);
}
</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-users-page>
        <PageHeader :title="title" />
        <div class="min-h-0 flex-1 overflow-y-auto" scroll-region>
            <div class="flex max-w-270 flex-col gap-6 px-3 py-4 sm:gap-7 sm:p-6">
                <template v-if="!isAlone">
                    <UsersOpening :users="users.users" @add="addUser" />
                </template>
                <template v-if="waiting.length > 0">
                    <section class="flex flex-col gap-3">
                        <div class="flex flex-wrap items-baseline gap-x-2.5">
                            <h2 class="m-0 text-body font-semibold text-text">
                                {{ translate("core.frontend.users.not_joined") }}
                            </h2>
                            <p class="m-0 text-small text-text-3">
                                {{ translate("core.frontend.users.not_joined_line") }}
                            </p>
                        </div>
                        <ul class="m-0 flex list-none flex-col gap-3 p-0">
                            <template v-for="user in waiting" :key="user.id">
                                <WaitingUser :user="user" :is-marked="user.id === markedId" />
                            </template>
                        </ul>
                    </section>
                </template>
                <JoinedUsers :users="joined" :is-alone="isAlone" @add="addUser" />
            </div>
        </div>
    </div>
</template>
