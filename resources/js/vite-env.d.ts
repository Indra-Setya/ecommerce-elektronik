/// <reference types="vite/client" />

import type { DefineComponent } from 'vue';
import type { route as ziggyRoute } from 'ziggy-js';

declare module '*.vue' {
    const component: DefineComponent<Record<string, unknown>, Record<string, unknown>, unknown>;
    export default component;
}

declare module 'vue' {
    interface ComponentCustomProperties {
        route: typeof ziggyRoute;
    }
}

declare global {
    const route: typeof ziggyRoute;
    interface Window {
        route: typeof ziggyRoute;
    }
}
