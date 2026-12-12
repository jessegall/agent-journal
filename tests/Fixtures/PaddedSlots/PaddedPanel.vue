<template>
    <div class="p-4">
        <slot />
    </div>
    <section :class="{ 'px-4 pt-3': isPadded }">
        <template v-if="hasDetail"><slot name="detail" /></template>
    </section>
    <div class="flex p-3">
        <component :is="slotComponent" />
    </div>
    <div class="p-5">
        <div class="flex"><slot name="footer" /></div>
    </div>
</template>
