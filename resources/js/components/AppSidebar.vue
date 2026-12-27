<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { CalendarClock, History, Settings, Sun } from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';

/**
 * Four destinations, matching what PeraFlow is for: what I can spend now,
 * what is coming, what already happened, and how my setup is defined.
 */
const mainNavItems: NavItem[] = [
    {
        title: 'Today',
        href: '/dashboard',
        icon: Sun,
    },
    {
        title: 'Timeline',
        href: '/timeline',
        icon: CalendarClock,
    },
    {
        title: 'Activity',
        href: '/activity',
        icon: History,
    },
    {
        title: 'Settings',
        href: '/settings/accounts',
        icon: Settings,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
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
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
