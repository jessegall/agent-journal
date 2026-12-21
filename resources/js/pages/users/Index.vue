<script setup lang="ts">
import { computed, ref } from "vue";
import PageHeader from "@components/reader/PageHeader.vue";
import { translate } from "@shared/translate";
import type { UsersPage } from "@/generated/types/core";
import AddPersonDialog from "./partials/AddPersonDialog.vue";
import InvitePeople from "./partials/InvitePeople.vue";
import PeopleOpening from "./partials/PeopleOpening.vue";
import PersonCard from "./partials/PersonCard.vue";
import WaitingPerson from "./partials/WaitingPerson.vue";

/**
 * Who can sign in to the journal: first those who still have to join, with their link, then a card for each person. The
 * only user finds an invitation to add someone beside their own card.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<UsersPage>>();

const MARK_MILLISECONDS = 1500;

// ----------[ State ]----------

const isAdding = ref(false);
const markedId = ref<string>();

// ----------[ Computed ]----------

const waiting = computed(() => props.users.users.filter((user) => !user.joinedOn));
const joined = computed(() => props.users.users.filter((user) => user.joinedOn));
const isAlone = computed(() => props.users.users.length === 1);

// ----------[ Methods ]----------

function close(addedId: string | undefined): void {
    isAdding.value = false;
    markedId.value = addedId;
    window.setTimeout(() => (markedId.value = undefined), MARK_MILLISECONDS);
}
</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-users-page>
        <PageHeader :title="title" />
        <div class="min-h-0 flex-1 overflow-y-auto" scroll-region>
            <div class="flex max-w-270 flex-col gap-6 px-3 py-4 sm:gap-7 sm:p-6">
                <template v-if="!isAlone">
                    <PeopleOpening :users="users.users" @add="isAdding = true" />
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
                            <WaitingPerson
                                v-for="user in waiting"
                                :key="user.id"
                                :user="user"
                                :is-marked="user.id === markedId"
                            />
                        </ul>
                    </section>
                </template>
                <section class="flex flex-col gap-3">
                    <template v-if="!isAlone">
                        <h2 class="m-0 text-body font-semibold text-text">
                            {{ translate("core.frontend.users.can_sign_in") }}
                        </h2>
                    </template>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-[repeat(auto-fill,minmax(300px,1fr))]">
                        <PersonCard
                            v-for="(user, index) in joined"
                            :key="user.id"
                            class="rise-in"
                            :style="{ '--rise-step': Math.min(index, 6) }"
                            :user="user"
                        />
                        <template v-if="isAlone">
                            <InvitePeople class="rise-in" :style="{ '--rise-step': 1 }" @add="isAdding = true" />
                        </template>
                    </div>
                </section>
            </div>
        </div>
        <template v-if="isAdding">
            <AddPersonDialog :users="users" @close="close" />
        </template>
    </div>
</template>
