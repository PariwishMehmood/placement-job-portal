<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    // Candidate props
    profileCompleteness: {
        type: Number,
        default: 0,
    },
    applicationCounts: {
        type: Object,
        default: () => ({}),
    },
    recentTimeline: {
        type: Array,
        default: () => [],
    },
    opportunitiesUrl: {
        type: String,
        default: '/opportunities',
    },

    // Employer props
    opportunityCounts: {
        type: Object,
        default: () => ({
            published: 0,
            pending: 0,
            closed: 0,
        }),
    },
    totalApplicants: {
        type: Number,
        default: 0,
    },
    funnel: {
        type: Object,
        default: () => ({
            shortlisted: 0,
            interview: 0,
            offered: 0,
            hired: 0,
            rejected: 0,
        }),
    },
    createOpportunityUrl: {
        type: String,
        default: '/opportunities/create',
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const role = computed(() => user.value?.role ?? 'candidate');

const isEmployer = computed(() => role.value === 'employer');

// Candidate computed values
const clampedCompleteness = computed(() =>
    Math.max(0, Math.min(100, Number(props.profileCompleteness) || 0))
);

const statusEntries = computed(() => {
    const order = [
        ['submitted', 'Submitted'],
        ['screening', 'Screening'],
        ['shortlisted', 'Shortlisted'],
        ['interview', 'Interview'],
        ['offered', 'Offered'],
        ['rejected', 'Rejected'],
    ];

    return order.map(([key, label]) => ({
        key,
        label,
        count: Number(props.applicationCounts?.[key] ?? 0),
    }));
});

const totalApplications = computed(() =>
    statusEntries.value.reduce((sum, item) => sum + item.count, 0)
);

// Employer computed values
const publishedCount = computed(() => Number(props.opportunityCounts?.published ?? 0));
const pendingCount = computed(() => Number(props.opportunityCounts?.pending ?? 0));
const closedCount = computed(() => Number(props.opportunityCounts?.closed ?? 0));

const funnelEntries = computed(() => [
    { key: 'shortlisted', label: 'Shortlisted', count: Number(props.funnel?.shortlisted ?? 0) },
    { key: 'interview', label: 'Interview', count: Number(props.funnel?.interview ?? 0) },
    { key: 'offered', label: 'Offered', count: Number(props.funnel?.offered ?? 0) },
    { key: 'hired', label: 'Hired', count: Number(props.funnel?.hired ?? 0) },
    { key: 'rejected', label: 'Rejected', count: Number(props.funnel?.rejected ?? 0) },
]);

const hasAnyOpportunities = computed(
    () => publishedCount.value + pendingCount.value + closedCount.value > 0
);
</script>

<template>
    <Head :title="isEmployer ? 'Employer Dashboard' : 'Candidate Dashboard'" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-semibold text-slate-900">
                        {{ isEmployer ? 'Employer Dashboard' : 'Candidate Dashboard' }}
                    </h1>
                    <p class="text-sm text-slate-500">
                        {{
                            isEmployer
                                ? 'Monitor your job listings, total applicants, and hiring funnel.'
                                : 'Track your profile readiness, application statuses, and recent updates.'
                        }}
                    </p>
                </div>

                <Link
                    v-if="isEmployer"
                    :href="createOpportunityUrl"
                    class="inline-flex items-center justify-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800"
                >
                    + Post Opportunity
                </Link>
                <Link
                    v-else
                    :href="opportunitiesUrl"
                    class="inline-flex items-center justify-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800"
                >
                    Browse Opportunities
                </Link>
            </div>
        </template>

        <!-- EMPLOYER DASHBOARD -->
        <div v-if="isEmployer" class="space-y-6">
            <section aria-labelledby="employer-metrics-heading">
                <h2 id="employer-metrics-heading" class="sr-only">Opportunity and applicant metrics</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Published Jobs
                        </div>
                        <div class="mt-2 text-3xl font-bold text-slate-900">
                            {{ publishedCount }}
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Pending Jobs
                        </div>
                        <div class="mt-2 text-3xl font-bold text-slate-900">
                            {{ pendingCount }}
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Closed Jobs
                        </div>
                        <div class="mt-2 text-3xl font-bold text-slate-900">
                            {{ closedCount }}
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Total Applicants
                        </div>
                        <div class="mt-2 text-3xl font-bold text-emerald-700">
                            {{ totalApplicants }}
                        </div>
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="funnel-heading">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 id="funnel-heading" class="text-base font-semibold text-slate-900">
                            Shortlisted / Hired Funnel
                        </h2>
                        <p class="text-sm text-slate-500">
                            Live applicant breakdown across your hiring stages.
                        </p>
                    </div>
                    <Link
                        :href="createOpportunityUrl"
                        class="text-sm font-medium text-slate-900 underline hover:text-slate-700"
                    >
                        Post Opportunity
                    </Link>
                </div>

                <div
                    v-if="!hasAnyOpportunities && totalApplicants === 0"
                    class="mt-4 rounded-xl border border-dashed border-slate-300 p-8 text-center"
                >
                    <p class="text-sm font-medium text-slate-900">No opportunities posted yet</p>
                    <p class="mt-1 text-sm text-slate-500">
                        Publish your first opportunity to start receiving applications and tracking your funnel.
                    </p>
                    <Link
                        :href="createOpportunityUrl"
                        class="mt-4 inline-flex items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800"
                    >
                        + Post Opportunity
                    </Link>
                </div>

                <div v-else class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    <div
                        v-for="stage in funnelEntries"
                        :key="stage.key"
                        class="rounded-lg border border-slate-200 bg-slate-50 p-4"
                    >
                        <div class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            {{ stage.label }}
                        </div>
                        <div class="mt-2 text-2xl font-bold text-slate-900">
                            {{ stage.count }}
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- CANDIDATE DASHBOARD -->
        <div v-else class="space-y-6">
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="profile-meter-heading">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 id="profile-meter-heading" class="text-base font-semibold text-slate-900">
                            Profile Completeness
                        </h2>
                        <p class="text-sm text-slate-500">
                            Calculated from your saved profile fields, resume, and skills.
                        </p>
                    </div>
                    <span class="text-2xl font-bold text-slate-900">{{ clampedCompleteness }}%</span>
                </div>

                <div
                    class="mt-4 h-3 w-full overflow-hidden rounded-full bg-slate-100"
                    role="progressbar"
                    :aria-valuenow="clampedCompleteness"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-label="Profile completeness"
                >
                    <div
                        class="h-full rounded-full bg-sky-600 transition-all duration-300"
                        :style="{ width: `${clampedCompleteness}%` }"
                    />
                </div>
            </section>

            <section aria-labelledby="status-counts-heading">
                <div class="mb-3 flex items-center justify-between">
                    <h2 id="status-counts-heading" class="text-base font-semibold text-slate-900">
                        Applications by Status
                    </h2>
                    <span class="text-sm text-slate-500">Total: {{ totalApplications }}</span>
                </div>

                <div
                    v-if="totalApplications === 0"
                    class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center"
                >
                    <p class="text-sm font-medium text-slate-900">No applications yet</p>
                    <p class="mt-1 text-sm text-slate-500">
                        Start applying to open roles to see your status breakdown here.
                    </p>
                    <Link
                        :href="opportunitiesUrl"
                        class="mt-4 inline-flex items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800"
                    >
                        Explore Opportunities
                    </Link>
                </div>

                <div v-else class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    <div
                        v-for="item in statusEntries"
                        :key="item.key"
                        class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm"
                    >
                        <div class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            {{ item.label }}
                        </div>
                        <div class="mt-2 text-2xl font-bold text-slate-900">
                            {{ item.count }}
                        </div>
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="timeline-heading">
                <h2 id="timeline-heading" class="text-base font-semibold text-slate-900">
                    Recent Status Timeline
                </h2>

                <div
                    v-if="!recentTimeline.length"
                    class="mt-4 rounded-lg border border-dashed border-slate-200 p-6 text-center text-sm text-slate-500"
                >
                    No status updates recorded yet.
                </div>

                <ol v-else class="mt-4 divide-y divide-slate-100">
                    <li
                        v-for="entry in recentTimeline"
                        :key="entry.id"
                        class="flex flex-col gap-1 py-3.5 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-slate-900 truncate">
                                {{ entry.opportunity_title }}
                                <span v-if="entry.company_name" class="font-normal text-slate-500">
                                    · {{ entry.company_name }}
                                </span>
                            </p>
                            <p class="text-xs text-slate-600">
                                <span v-if="entry.from_status" class="capitalize">{{ entry.from_status }} → </span>
                                <span class="font-semibold capitalize text-slate-900">{{ entry.to_status }}</span>
                                <span v-if="entry.note"> — {{ entry.note }}</span>
                            </p>
                        </div>
                        <time class="text-xs text-slate-400 shrink-0">{{ entry.created_at }}</time>
                    </li>
                </ol>
            </section>
        </div>
    </AuthenticatedLayout>
</template>