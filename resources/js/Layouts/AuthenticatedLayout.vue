<script setup>
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const mobileMenuOpen = ref(false);
const dismissedFlash = ref({
    success: false,
    error: false,
    info: false,
});

const user = computed(() => page.props.auth?.user ?? null);
const role = computed(() => user.value?.role ?? 'candidate');

const flash = computed(() => page.props.flash ?? {});

watch(
    () => page.props.flash,
    () => {
        dismissedFlash.value = { success: false, error: false, info: false };
    },
    { deep: true }
);

const roleBadgeClasses = computed(() => {
    switch (role.value) {
        case 'admin':
            return 'bg-purple-100 text-purple-800 border-purple-200';
        case 'employer':
            return 'bg-emerald-100 text-emerald-800 border-emerald-200';
        default:
            return 'bg-sky-100 text-sky-800 border-sky-200';
    }
});

const navItems = computed(() => {
    const items = [
        { label: 'Dashboard', href: '/dashboard', match: '/dashboard' },
    ];

    if (role.value === 'employer') {
        items.push(
            { label: 'Post Opportunity', href: '/opportunities/create', match: '/opportunities/create' },
            { label: 'My Opportunities', href: '/opportunities', match: '/opportunities' },
        );
    } else if (role.value === 'candidate') {
        items.push(
            { label: 'Browse Opportunities', href: '/opportunities', match: '/opportunities' },
            { label: 'Profile', href: '/profile', match: '/profile' },
        );
    }

    return items;
});

function isActive(matchPath) {
    return page.url === matchPath || page.url.startsWith(`${matchPath}/`);
}
</script>

<template>
    <div class="min-h-screen bg-slate-50 text-slate-900">
        <!-- Mobile slide-over drawer -->
        <div
            v-if="mobileMenuOpen"
            class="fixed inset-0 z-40 lg:hidden"
            role="dialog"
            aria-modal="true"
            aria-label="Mobile navigation"
        >
            <div
                class="fixed inset-0 bg-slate-900/50"
                @click="mobileMenuOpen = false"
            />
            <aside class="relative flex w-72 max-w-[85vw] flex-col bg-white h-full shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-200 px-4 py-4">
                    <span class="text-base font-semibold tracking-tight">Placement.pk</span>
                    <button
                        type="button"
                        class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700"
                        aria-label="Close navigation menu"
                        @click="mobileMenuOpen = false"
                    >
                        ✕
                    </button>
                </div>

                <nav class="flex-1 space-y-1 px-3 py-4" aria-label="Sidebar">
                    <Link
                        v-for="item in navItems"
                        :key="item.href"
                        :href="item.href"
                        class="block rounded-lg px-3 py-2 text-sm font-medium transition"
                        :class="isActive(item.match)
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-700 hover:bg-slate-100'"
                        @click="mobileMenuOpen = false"
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <div v-if="user" class="border-t border-slate-200 p-4 space-y-2">
                    <div class="text-sm font-medium truncate">{{ user.name }}</div>
                    <span
                        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium capitalize"
                        :class="roleBadgeClasses"
                    >
                        {{ role }}
                    </span>
                    <Link
                        href="/logout"
                        method="post"
                        as="button"
                        class="mt-2 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-left text-xs font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Log out
                    </Link>
                </div>
            </aside>
        </div>

        <div class="flex min-h-screen">
            <!-- Desktop sidebar -->
            <aside class="hidden lg:flex lg:w-64 lg:flex-col lg:border-r lg:border-slate-200 lg:bg-white">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <Link href="/dashboard" class="text-base font-semibold tracking-tight text-slate-900">
                        Placement.pk
                    </Link>
                    <span
                        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium capitalize"
                        :class="roleBadgeClasses"
                    >
                        {{ role }}
                    </span>
                </div>

                <nav class="flex-1 space-y-1 px-3 py-4" aria-label="Primary navigation">
                    <Link
                        v-for="item in navItems"
                        :key="item.href"
                        :href="item.href"
                        class="block rounded-lg px-3 py-2 text-sm font-medium transition"
                        :class="isActive(item.match)
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-700 hover:bg-slate-100'"
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <div v-if="user" class="border-t border-slate-200 p-4">
                    <div class="text-sm font-medium truncate">{{ user.name }}</div>
                    <div class="text-xs text-slate-500 truncate">{{ user.email }}</div>
                    <Link
                        href="/logout"
                        method="post"
                        as="button"
                        class="mt-3 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-center text-xs font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Log out
                    </Link>
                </div>
            </aside>

            <!-- Main content column -->
            <div class="flex min-w-0 flex-1 flex-col">
                <!-- Mobile top bar -->
                <header class="sticky top-0 z-20 flex items-center justify-between border-b border-slate-200 bg-white px-4 py-3 lg:hidden">
                    <button
                        type="button"
                        class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm font-medium text-slate-700"
                        aria-label="Open navigation menu"
                        @click="mobileMenuOpen = true"
                    >
                        Menu
                    </button>
                    <span class="text-sm font-semibold">Placement.pk</span>
                    <span
                        class="inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-medium capitalize"
                        :class="roleBadgeClasses"
                    >
                        {{ role }}
                    </span>
                </header>

                <!-- Optional page header slot -->
                <div v-if="$slots.header" class="border-b border-slate-200 bg-white px-4 py-4 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>

                <!-- Flash banners -->
                <div class="space-y-2 px-4 pt-4 sm:px-6 lg:px-8" aria-live="polite">
                    <div
                        v-if="flash.success && !dismissedFlash.success"
                        class="flex items-center justify-between rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900"
                        role="status"
                    >
                        <span>{{ flash.success }}</span>
                        <button
                            type="button"
                            class="ml-4 text-xs font-semibold text-emerald-700 hover:text-emerald-950"
                            @click="dismissedFlash.success = true"
                        >
                            Dismiss
                        </button>
                    </div>

                    <div
                        v-if="flash.error && !dismissedFlash.error"
                        class="flex items-center justify-between rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900"
                        role="alert"
                    >
                        <span>{{ flash.error }}</span>
                        <button
                            type="button"
                            class="ml-4 text-xs font-semibold text-rose-700 hover:text-rose-950"
                            @click="dismissedFlash.error = true"
                        >
                            Dismiss
                        </button>
                    </div>

                    <div
                        v-if="flash.info && !dismissedFlash.info"
                        class="flex items-center justify-between rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900"
                        role="status"
                    >
                        <span>{{ flash.info }}</span>
                        <button
                            type="button"
                            class="ml-4 text-xs font-semibold text-sky-700 hover:text-sky-950"
                            @click="dismissedFlash.info = true"
                        >
                            Dismiss
                        </button>
                    </div>
                </div>

                <!-- Page body -->
                <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    <slot />
                </main>
            </div>
        </div>
    </div>
</template>