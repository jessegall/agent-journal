<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Avatar from "@kit/Avatar";
import SegmentedControl from "@kit/SegmentedControl";
import SegmentedItem from "@kit/SegmentedItem";
import { accountsPage } from "@kit/sessionStarts";
import type { StartDriverChoice, StartDriver } from "../../../composables/useStartDriverChoice";

/**
 * The start choices the start picker and the New chat dialog share: the signed-in drivers as big cards naming their
 * account, the account when a driver has several, the model and the effort; arrow keys move within a group and Enter
 * asks to start.
 */
type Choosing = Pick<StartDriverChoice, "startable" | "notSignedIn" | "chosen" | "accountId" | "model" | "effort" | "chooseDriver">;

const props = defineProps<{ choice: Choosing; disabled: boolean }>();
const emit = defineEmits<{ submit: [] }>();

type Group = "driver" | "account" | "model" | "effort";

function accountLabelOf(driver: StartDriver): string {
  return driver.accounts[0]?.label ?? "";
}

function pick(group: Group, value: string): void {
  const driver = props.choice.chosen.value;

  if (props.disabled) {
    return;
  }

  if (group === "driver") {
    const next = props.choice.startable.value.find((each) => each.family === value);

    if (next !== undefined) {
      props.choice.chooseDriver(next);
    }

    return;
  }

  if (driver === undefined) {
    return;
  }

  ({ account: props.choice.accountId, model: props.choice.model, effort: props.choice.effort })[group].value = value;
}

const optionClass =
  "flex min-h-11 items-center gap-2.5 rounded-field border border-border-2 px-3 py-2 text-left text-text-2 " +
  "hover:border-border-3 hover:bg-hover hover:text-text aria-checked:border-text aria-checked:bg-sel " +
  "aria-checked:text-text aria-checked:shadow-[inset_0_0_0_1px_var(--text)] disabled:opacity-60 " +
  "focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus";
</script>

<template>
  <div>
      <div id="start-driver-label" class="mt-3 mb-1.5 text-group tracking-[.06em] text-text-4 uppercase">Driver</div>
      <SegmentedControl
        bare
        label="Driver"
        :items="choice.startable.value.map((driver) => ({ value: driver.family, label: driver.label }))"
        :model-value="choice.chosen.value?.family ?? ''"
        class="grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] gap-2"
        :disabled="disabled"
        @update:model-value="pick('driver', $event)"
        @keydown.enter.prevent="emit('submit')"
      >
        <template #items>
          <SegmentedItem
            v-for="driver in choice.startable.value"
            :key="driver.family"
            :value="driver.family"
            bare
            :class="optionClass"
            :disabled="disabled"
            :data-start-option="`driver:${driver.family}`"
          >
            <Avatar :participant="{ kind: 'agent', driver: driver.family }" />
            <span class="flex min-w-0 flex-col leading-[1.3]">
              <b class="text-card font-medium text-text" data-start-label>{{ driver.label }}</b>
              <small class="truncate text-meta text-text-3">{{ accountLabelOf(driver) }}</small>
            </span>
          </SegmentedItem>
        </template>
      </SegmentedControl>
      <template v-if="choice.notSignedIn.value.length > 0">
        <p class="mt-2 text-small text-text-3" data-not-signed-in>
          {{ choice.notSignedIn.value.map((driver) => driver.label).join(" and ") }}
          {{ choice.notSignedIn.value.length > 1 ? "are" : "is" }} not signed in.
          <Link :href="accountsPage.url()" class="underline">Add an account</Link>
        </p>
      </template>

      <template v-if="choice.chosen.value">
        <template v-if="choice.chosen.value.accounts.length > 1">
          <div id="start-account-label" class="mt-3 mb-1.5 text-group tracking-[.06em] text-text-4 uppercase">Account</div>
          <SegmentedControl
            bare
            label="Account"
            :items="choice.chosen.value.accounts.map((account) => ({ value: account.id, label: account.label }))"
            :model-value="choice.accountId.value ?? ''"
            class="grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] gap-2"
            :disabled="disabled"
            @update:model-value="pick('account', $event)"
            @keydown.enter.prevent="emit('submit')"
          >
            <template #items>
              <SegmentedItem
                v-for="account in choice.chosen.value.accounts"
                :key="account.id"
                :value="account.id"
                bare
                :class="optionClass"
                :disabled="disabled"
                :data-start-option="`account:${account.id}`"
              >
                <b class="text-card font-medium text-text" data-start-label>{{ account.label }}</b>
              </SegmentedItem>
            </template>
          </SegmentedControl>
        </template>

        <div id="start-model-label" class="mt-3 mb-1.5 text-group tracking-[.06em] text-text-4 uppercase">Model</div>
        <SegmentedControl
          bare
          label="Model"
          :items="choice.chosen.value.models.map((value) => ({ value, label: value }))"
          :model-value="choice.model.value ?? ''"
          class="grid grid-cols-[repeat(auto-fill,minmax(130px,1fr))] gap-2"
          :disabled="disabled"
          @update:model-value="pick('model', $event)"
          @keydown.enter.prevent="emit('submit')"
        >
          <template #items>
            <SegmentedItem
              v-for="each in choice.chosen.value.models"
              :key="each"
              :value="each"
              bare
              :class="optionClass"
              :disabled="disabled"
              :data-start-option="`model:${each}`"
            >
              <span class="flex flex-col leading-[1.3]">
                <b class="text-card font-medium text-text" data-start-label>{{ each }}</b>
                <template v-if="each === choice.chosen.value.defaultModel">
                  <small class="text-meta text-text-3">Default</small>
                </template>
              </span>
            </SegmentedItem>
          </template>
        </SegmentedControl>

        <div id="start-effort-label" class="mt-3 mb-1.5 text-group tracking-[.06em] text-text-4 uppercase">Effort</div>
        <SegmentedControl
          bare
          label="Effort"
          :items="choice.chosen.value.efforts.map((value) => ({ value, label: value }))"
          :model-value="choice.effort.value ?? ''"
          class="grid grid-cols-[repeat(auto-fill,minmax(84px,1fr))] gap-2"
          :disabled="disabled"
          @update:model-value="pick('effort', $event)"
          @keydown.enter.prevent="emit('submit')"
        >
          <template #items>
            <SegmentedItem
              v-for="each in choice.chosen.value.efforts"
              :key="each"
              :value="each"
              bare
              :class="[optionClass, 'min-h-9 justify-center text-text capitalize']"
              :disabled="disabled"
              :data-start-option="`effort:${each}`"
            >
              {{ each }}
            </SegmentedItem>
          </template>
        </SegmentedControl>
      </template>

  </div>
</template>
