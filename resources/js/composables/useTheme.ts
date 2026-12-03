import { computed, onMounted, onUnmounted, ref } from 'vue';

export type ThemePreference = 'light dark' | 'light' | 'dark';

const STORAGE_KEY = 'color-scheme';

function readStoredPreference(): ThemePreference {
    try {
        const value = localStorage.getItem(STORAGE_KEY);
        if (value === 'light' || value === 'dark') {
            return value;
        }
    } catch {
        // Ignore storage restrictions
    }
    return 'light dark';
}

function applyMetaContent(pref: ThemePreference): void {
    const meta = document.querySelector<HTMLMetaElement>('meta[name="color-scheme"]');
    if (meta) {
        meta.content = pref;
    }
}

export function useTheme() {
    const preference = ref<ThemePreference>(readStoredPreference());
    const systemDark = ref<boolean>(
        typeof window !== 'undefined' && window.matchMedia('(prefers-color-scheme: dark)').matches,
    );

    const resolvedTheme = computed<'light' | 'dark'>(() => {
        if (preference.value === 'light' || preference.value === 'dark') {
            return preference.value;
        }
        return systemDark.value ? 'dark' : 'light';
    });

    function setPreference(next: ThemePreference): void {
        preference.value = next;
        applyMetaContent(next);
        try {
            if (next === 'light dark') {
                localStorage.removeItem(STORAGE_KEY);
            } else {
                localStorage.setItem(STORAGE_KEY, next);
            }
        } catch {
            // Ignore storage errors
        }
    }

    function toggleTheme(): void {
        const target: 'light' | 'dark' = resolvedTheme.value === 'dark' ? 'light' : 'dark';
        const currentSystem: 'light' | 'dark' = systemDark.value ? 'dark' : 'light';
        if (target === currentSystem) {
            setPreference('light dark');
        } else {
            setPreference(target);
        }
    }

    let mediaQuery: MediaQueryList | null = null;

    const handleMediaChange = (event: MediaQueryListEvent) => {
        systemDark.value = event.matches;
    };

    const handleStorageChange = (event: StorageEvent) => {
        if (event.key === STORAGE_KEY) {
            const next = readStoredPreference();
            preference.value = next;
            applyMetaContent(next);
        }
    };

    onMounted(() => {
        mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
        systemDark.value = mediaQuery.matches;
        mediaQuery.addEventListener('change', handleMediaChange);
        window.addEventListener('storage', handleStorageChange);
        applyMetaContent(preference.value);
    });

    onUnmounted(() => {
        mediaQuery?.removeEventListener('change', handleMediaChange);
        window.removeEventListener('storage', handleStorageChange);
    });

    return {
        preference,
        resolvedTheme,
        setPreference,
        toggleTheme,
    };
}
