<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { SidebarProvider } from '@/components/ui/sidebar';
import type { AppVariant, PageProps } from '@/types';

type Props = {
    variant?: AppVariant;
};

withDefaults(defineProps<Props>(), {
    variant: 'sidebar',
});

const page = usePage<PageProps>();
const isCashier = computed(() => page.props.auth.user?.role === 'cajero');

const defaultOpen = computed<boolean | undefined>(() =>
    isCashier.value ? false : undefined,
);
</script>

<template>
    <div v-if="variant === 'header'" class="flex min-h-screen w-full flex-col">
        <slot />
    </div>
    <SidebarProvider v-else :default-open="defaultOpen">
        <slot />
    </SidebarProvider>
</template>
