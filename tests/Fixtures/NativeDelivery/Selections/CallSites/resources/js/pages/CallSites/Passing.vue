<script setup lang="ts">
import { Deferred, Link, router as inertia, usePoll, useProp, WhenVisible } from "@inertiajs/vue3";
import PagerLink from "../../components/PagerLink.vue";

const { visit } = inertia;
const SELECTED = ["items"];
const visibleKeys = ["items"];
const { value: items } = useProp<string[]>("items");

defineProps<{ panel?: { items: string[] } }>();

usePoll(5000, { only: ["items"] });

function refresh(): void {
    inertia.reload({ only: ["items"] });
}

function leave(): void {
    visit("/call-sites", { only: SELECTED });
}

function keepRest(): void {
    inertia.reload({ except: ["panel"] });
}
</script>

<template>
    <Link href="/call-sites" :only="['items']">Link</Link>
    <PagerLink href="/call-sites" :only="['items']">Next</PagerLink>
    <WhenVisible :data="visibleKeys"><p>{{ items }}</p></WhenVisible>
    <Deferred :data="['items', 'panel']"><p>{{ panel }}</p></Deferred>
    <button type="button" @click="refresh(); leave(); keepRest()">Go</button>
</template>
