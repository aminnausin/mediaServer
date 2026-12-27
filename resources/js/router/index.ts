import type { NavigationGuardNext, RouteLocationNormalizedGeneric, RouteLocationNormalizedLoadedGeneric } from 'vue-router';

import { createRouter, createWebHistory } from 'vue-router';
import { resetUserDependantQueries } from '@/service/vue-query';
import { useContentStore } from '@/stores/ContentStore';
import { useAuthStore } from '@/stores/AuthStore';
import { toTitleCase } from '@/service/util';
import { useAuth } from '@/composables/auth/useAuth';
import { logout } from '@/service/authAPI';
import { FLAGS } from '@/config/featureFlags';
import { toast } from '@aminnausin/cedar-ui';

import ErrorView from '@/views/ErrorView.vue';
import LoginView from '@/views/LoginView.vue';
import nProgress from 'nprogress';

interface RouteMeta {
    title?: string;
    protected?: boolean;
    redirect?: string;
    guestOnly?: boolean;
}

export const router = createRouter({
    history: createWebHistory(),
    routes: [
        {
            path: '/',
            name: 'root',
            component: () => import('@/views/RootView.vue'),
        },
        {
            path: '/setup',
            name: 'setup',
            component: () => import('@/views/SetupView.vue'),
        },
        {
            path: '/home',
            redirect: '/',
        },
        {
            path: '/explore',
            name: 'explore',
            meta: { name: 'Explore' },
            component: () => import('@/views/ExploreView.vue'),
        },
        {
            path: '/login',
            name: 'login',
            component: LoginView,
            meta: { guestOnly: true },
        },
        {
            path: '/recovery',
            name: 'recovery',
            component: () => import('@/views/RecoveryView.vue'),
            meta: { guestOnly: true },
        },
        {
            path: '/register',
            name: 'register',
            component: () => import('@/views/RegisterView.vue'),
            meta: { guestOnly: true },
        },
        {
            path: '/reset-password/:token',
            name: 'reset-password',
            component: () => import('@/views/ResetPasswordView.vue'),
            meta: { guestOnly: true },
        },
        {
            path: '/logout',
            name: 'logout',
            beforeEnter: async (_, from, next) => {
                const authStore = useAuthStore();
                const contentStore = useContentStore();
                const meta = from.meta as { title?: string; protected?: boolean };

                let nextPath = from.fullPath;
                let nextTitle = meta?.title ?? toTitleCase(`${from.name?.toString()}`);
                try {
                    if (authStore.isAuthenticated) {
                        await logout(); // call API only if session is thought to be valid
                        contentStore.clearUserContentState();
                    }
                } catch (error: any) {
                    if (error?.response?.status !== 419 && error?.response?.status !== 401) {
                        toast.error(`Unable to logout.`);
                        console.error(error);
                    }

                    await resetUserDependantQueries();
                }

                authStore.clearAuthState();
                authStore.clearGuestToken();
                await authStore.initGuestToken();

                if (meta?.protected || from.name === 'logout') {
                    nextPath = '/';
                    nextTitle = 'Home';
                }

                document.title = nextTitle;
                next(nextPath);
            },
            component: {
                render: () => 'div',
            },
        },
        {
            path: '/history',
            name: 'history',
            meta: { protected: true },
            component: () => import('@/views/HistoryView.vue'),
        },
        {
            path: '/@',
            redirect: '/@me',
        },
        {
            path: '/profile',
            redirect: '/@me',
        },
        {
            path: '/@me',
            redirect: () => {
                const { userData } = useAuth();
                return userData.value?.id ? { name: 'profile', params: { username: userData.value.name } } : { name: 'login', query: { redirect: '/@me' } };
            },
        },
        {
            path: '/@:username/:tab?',
            name: 'profile',
            component: () => import('@/views/ProfileView.vue'),
        },
        {
            path: '/profile/:username/:tab?',
            redirect: (to) => ({
                name: 'profile',
                params: to.params,
            }),
        },
        {
            path: '/settings/:tab(preferences)', // Explicitly included because this one isn't protected
            name: 'preferences',
            meta: { protected: false },
            component: () => import('@/views/SettingsView.vue'),
        },
        {
            path: '/settings/:tab/:id?',
            name: 'settings',
            meta: { protected: true, redirect: '/settings/preferences' },
            component: () => import('@/views/SettingsView.vue'),
            props: true,
        },
        {
            path: '/settings',
            redirect: '/settings/preferences',
        },
        {
            path: '/config/:tab/:id?',
            name: 'config',
            meta: { protected: true, redirect: '/settings' },
            component: () => import('@/views/ConfigView.vue'),
            props: true,
        },
        {
            path: '/config',
            meta: { protected: true, redirect: '/settings' },
            redirect: '/config/general',
        },
        {
            path: '/dashboard/:tab/:id?',
            name: 'dashboard',
            meta: { protected: true },
            component: () => import('@/views/DashboardView.vue'),
        },
        {
            path: '/dashboard',
            meta: { protected: true },
            redirect: '/dashboard/analytics',
        },
        {
            path: '/:category/:folder/details/:tab?',
            name: 'folder-details',
            component: () => import('@/views/FolderView.vue'),
        },
        {
            path: '/:category/:folder?',
            name: 'home',
            component: () => import('@/views/VideoView.vue'),
        },
        {
            path: '/403',
            name: '403',
            component: ErrorView,
            meta: { code: 403, message: 'Access Forbidden' },
        },
        {
            path: '/404',
            name: '404',
            component: ErrorView,
            meta: { code: 404, message: 'Not Found' },
        },
        {
            path: '/500',
            name: '500',
            component: ErrorView,
            meta: { code: 500, message: 'Server Error' },
        },
        {
            path: '/:pathMatch(.*)*',
            redirect: '/404',
        },
    ],
});

const redirectAfterLogin = async (to: RouteLocationNormalizedGeneric, next: NavigationGuardNext, meta: RouteMeta) => {
    const authStore = useAuthStore();
    if (authStore.userData || (await authStore.fetchUser())) {
        // Logged in -> user and page is protected
        next();
        return;
    }

    // Not logged in -> no user and page is protected

    // If a redirect is specified and no user is present, don't prompt login
    if (meta.redirect) {
        return next({ path: meta.redirect });
    }

    // Otherwise prompt login
    next({
        name: 'login',
        query: {
            redirect: to.fullPath,
        },
    });
};

const redirectGuest = async (to: RouteLocationNormalizedGeneric, from: RouteLocationNormalizedLoadedGeneric, next: NavigationGuardNext) => {
    const authStore = useAuthStore();

    if (authStore.userData || (await authStore.fetchUser(false))) {
        return next({ path: '/' });
    }

    // If going to 'login' and no redirect was specified, but the previous path had a value, navigate to login with a redirect to the previous page
    if (to.name === 'login' && !to.query.redirect && from.fullPath !== '/') {
        return next({
            name: 'login',
            query: { redirect: from.fullPath },
        });
    }

    return next();
};

router.beforeEach(async (to, from, next) => {
    const meta = to.meta as RouteMeta;

    if (FLAGS.USE_NPROGRESS) nProgress.start();

    // If going to a route that isnt included in the list, set the page title to the route title
    if (to?.name && !['logout', 'root', 'home', 'folder-details', 'dashboard'].includes(to.name.toString())) {
        document.title = meta.title ?? toTitleCase(`${to.name?.toString()}`); // Update Page Title
    }
    // Block logged in users if the route is guest-only
    if (to.meta.guestOnly) {
        return redirectGuest(to, from, next);
    }

    const isProtected = to.matched.some((r) => r.meta?.protected);

    // Proceed to next route if unprotected
    if (!isProtected) {
        return next();
    }

    // If the route is protected, check auth
    return redirectAfterLogin(to, next, meta);
});

router.afterEach((to) => {
    if (FLAGS.USE_NPROGRESS) nProgress.done(true);

    try {
        if (typeof window.plausible === 'function') {
            window.plausible('pageview', { u: to.fullPath });
        }
    } catch (error) {
        console.warn('Plausible Failed', error);
    }

    // Scroll to top on every spa page load
    if (to?.name === 'home') return;

    const root = document.getElementById('root');
    root?.scrollIntoView();
});

export default router;
