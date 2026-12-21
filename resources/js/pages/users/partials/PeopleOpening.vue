<script setup lang="ts">
import { computed } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { UserItemData } from "@/generated/types/core";
import PersonFace from "./PersonFace.vue";

/**
 * The opening of the page: everyone's faces, how many there are and who still has to join, and the way to add someone.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    users: UserItemData[];
}>();

const emit = defineEmits<{
    add: [];
}>();

const SHOWN = 6;

// ----------[ Computed ]----------

const waitingCount = computed(() => props.users.filter((user) => !user.joinedOn).length);

const line = computed(() =>
    waitingCount.value === 0
        ? translate("core.frontend.users.everyone_joined")
        : translate("core.frontend.users.waiting", {
              count: waitingCount.value,
              joined: props.users.length - waitingCount.value,
          }),
);
</script>

<template>
    <section class="flex flex-col gap-4 sm:flex-row sm:items-center" data-people-opening>
        <div class="flex pl-1.5" aria-hidden="true">
            <PersonFace
                v-for="user in users.slice(0, SHOWN)"
                :key="user.id"
                class="-ml-1.5 ring-2 ring-bg"
                :user="user"
            />
        </div>
        <div class="min-w-0 flex-1">
            <h2 class="m-0 text-reader font-semibold text-text">
                {{ translate("core.frontend.users.count", { count: users.length }) }}
            </h2>
            <p class="m-0 text-body text-text-3">{{ line }}</p>
        </div>
        <PrimaryButton class="justify-center" @click="emit('add')">
            <Icon name="userplus" :size="14" />
            {{ translate("core.frontend.users.add") }}
        </PrimaryButton>
    </section>
</template>
