import { createInertiaApp } from '@inertiajs/react';
import type { ResolvedComponent } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

const appPages = import.meta.glob<ResolvedComponent>('./pages/**/*.{tsx,jsx}');
const modulePages = import.meta.glob<ResolvedComponent>(
    '/modules/*/resources/js/Pages/**/*.{tsx,jsx}',
);

function resolveInertiaPage(name: string) {
    const extensions = ['.tsx', '.jsx'];

    const parts = name.split('/');

    if (parts.length > 1) {
        const moduleDir = parts[0];
        const pagePath = parts.slice(1).join('/');
        const moduleCandidates = extensions.map(
            (extension) =>
                `/modules/${moduleDir}/resources/js/Pages/${pagePath}${extension}`,
        );
        const moduleKey = moduleCandidates.find(
            (candidate) => candidate in modulePages,
        );

        if (moduleKey) {
            return modulePages[moduleKey]();
        }
    }

    const appCandidates = extensions.map(
        (extension) => `./pages/${name}${extension}`,
    );
    const appKey = appCandidates.find((candidate) => candidate in appPages);

    if (appKey) {
        return appPages[appKey]();
    }

    return Promise.reject(new Error(`Unable to locate Inertia page: ${name}`));
}

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: resolveInertiaPage,
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();
