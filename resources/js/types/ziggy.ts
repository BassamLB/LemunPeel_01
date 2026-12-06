import { Config, RouteParams } from 'ziggy-js';

declare global {
    function route(): Config;
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    function route(name: string, params?: RouteParams<typeof name> | number | string | Record<string, any> | any[], absolute?: boolean): string;
}

declare module '@vue/runtime-core' {
    interface ComponentCustomProperties {
        route: typeof route;
    }
}
