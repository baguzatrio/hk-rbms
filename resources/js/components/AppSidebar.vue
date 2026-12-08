<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { usePage } from '@inertiajs/vue3';
import {
    Home,
    LayoutGrid,
    CalendarPlus,
    CalendarDays,
    ClipboardCheck,
    Building2,
    Users,
    Building,
    History
} from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';

import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import admin from '@/routes/admin';
import bookings from '@/routes/bookings';
import schedule from '@/routes/schedule';
import type { NavItem } from '@/types';

const page = usePage();
const user = computed(() => page.props.auth.user);
const pendingCount = computed(() => user.value?.pendingCount || 0);

const userMenu: NavItem[] = [
    {
        isHeader: true,
        title: 'Menu Utama',
        href: '#',
    },
    {
        title: 'Beranda',
        href: dashboard(),
        icon: Home,
    },
    {
        isHeader: true,
        title: 'Pemesanan',
        href: '#',
    },
    {
        title: 'Pemesanan Ruangan',
        href: bookings.index(),
        icon: CalendarPlus,
    },
];

const adminMenu = computed<NavItem[]>(() => [
    {
        isHeader: true,
        title: 'Menu Utama',
        href: '#',
    },
    {
        title: 'Beranda',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        isHeader: true,
        title: 'Data Utama',
        href: '#',
    },
    {
        title: 'Ruangan',
        href: admin.rooms.index(),
        icon: Building2,
    },
    {
        title: 'Pengguna',
        href: admin.users.index(),
        icon: Users,
    },
    {
        title: 'Organisasi',
        href: admin.organizations.index(),
        icon: Building,
    },
    {
        isHeader: true,
        title: 'Pemesanan',
        href: '#',
    },
    {
        title: 'Kelola Pemesanan',
        href: admin.bookings.index(),
        icon: ClipboardCheck,
        badge: pendingCount.value,
    },
    {
        title: 'Jadwal Rapat',
        href: schedule.index(),
        icon: CalendarDays,
    },
    {
        isHeader: true,
        title: 'Sistem',
        href: '#',
    },
    {
        title: 'Riwayat Aktivitas',
        href: admin.logs.index(),
        icon: History,
    },
    // {
    //     title: 'Tampilan Ruangan',
    //     href: '/admin/display',
    //     icon: Monitor,
    // },
]);

const mainNavItems = computed(() => {
    if (user.value?.role === 'admin') {
        return adminMenu.value;
    }

    return userMenu;
});


const footerNavItems: NavItem[] = [

];
</script>

<template>
    <Sidebar collapsible="icon" variant="sidebar">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
