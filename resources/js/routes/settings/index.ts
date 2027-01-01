import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
import systemLog956ac2 from './system-log'
import processes4c5c32 from './processes'
import requestLog127614 from './request-log'
import services11ad26 from './services'
import healthC4695b from './health'
import domains from './domains'
import extensions47f2c8 from './extensions'
import machines39e471 from './machines'
/**
* @see \App\Http\Controllers\Settings\RequestUninstallController::__invoke
* @route '/settings/uninstall'
*/
export const uninstall = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: uninstall.url(options),
    method: 'post',
})

uninstall.definition = {
    methods: ["post"],
    url: '/settings/uninstall',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\RequestUninstallController::__invoke
* @route '/settings/uninstall'
*/
uninstall.url = (options?: RouteQueryOptions) => {
    return uninstall.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\RequestUninstallController::__invoke
* @route '/settings/uninstall'
*/
uninstall.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: uninstall.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\RequestFactoryResetController::__invoke
* @route '/settings/factory-reset'
*/
export const factoryReset = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: factoryReset.url(options),
    method: 'post',
})

factoryReset.definition = {
    methods: ["post"],
    url: '/settings/factory-reset',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\RequestFactoryResetController::__invoke
* @route '/settings/factory-reset'
*/
factoryReset.url = (options?: RouteQueryOptions) => {
    return factoryReset.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\RequestFactoryResetController::__invoke
* @route '/settings/factory-reset'
*/
factoryReset.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: factoryReset.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\UpdateSettingController::__invoke
* @route '/settings/{setting}'
*/
export const update = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

update.definition = {
    methods: ["post"],
    url: '/settings/{setting}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\UpdateSettingController::__invoke
* @route '/settings/{setting}'
*/
update.url = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { setting: args }
    }

    if (Array.isArray(args)) {
        args = {
            setting: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        setting: args.setting,
    }

    return update.definition.url
            .replace('{setting}', parsedArgs.setting.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\UpdateSettingController::__invoke
* @route '/settings/{setting}'
*/
update.post = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\ResetSettingController::__invoke
* @route '/settings/{setting}/reset'
*/
export const reset = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reset.url(args, options),
    method: 'post',
})

reset.definition = {
    methods: ["post"],
    url: '/settings/{setting}/reset',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\ResetSettingController::__invoke
* @route '/settings/{setting}/reset'
*/
reset.url = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { setting: args }
    }

    if (Array.isArray(args)) {
        args = {
            setting: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        setting: args.setting,
    }

    return reset.definition.url
            .replace('{setting}', parsedArgs.setting.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\ResetSettingController::__invoke
* @route '/settings/{setting}/reset'
*/
reset.post = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reset.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\OpenDomainSettingsController::__invoke
* @route '/settings/{domain}'
*/
export const domain = (args: { domain: string | number } | [domain: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: domain.url(args, options),
    method: 'get',
})

domain.definition = {
    methods: ["get","head"],
    url: '/settings/{domain}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Settings\OpenDomainSettingsController::__invoke
* @route '/settings/{domain}'
*/
domain.url = (args: { domain: string | number } | [domain: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { domain: args }
    }

    if (Array.isArray(args)) {
        args = {
            domain: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        domain: args.domain,
    }

    return domain.definition.url
            .replace('{domain}', parsedArgs.domain.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\OpenDomainSettingsController::__invoke
* @route '/settings/{domain}'
*/
domain.get = (args: { domain: string | number } | [domain: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: domain.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\OpenDomainSettingsController::__invoke
* @route '/settings/{domain}'
*/
domain.head = (args: { domain: string | number } | [domain: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: domain.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/system-log'
*/
export const systemLog = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: systemLog.url(options),
    method: 'get',
})

systemLog.definition = {
    methods: ["get","head"],
    url: '/settings/system-log',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/system-log'
*/
systemLog.url = (options?: RouteQueryOptions) => {
    return systemLog.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/system-log'
*/
systemLog.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: systemLog.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/system-log'
*/
systemLog.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: systemLog.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/processes'
*/
export const processes = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: processes.url(options),
    method: 'get',
})

processes.definition = {
    methods: ["get","head"],
    url: '/settings/processes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/processes'
*/
processes.url = (options?: RouteQueryOptions) => {
    return processes.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/processes'
*/
processes.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: processes.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/processes'
*/
processes.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: processes.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/request-log'
*/
export const requestLog = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: requestLog.url(options),
    method: 'get',
})

requestLog.definition = {
    methods: ["get","head"],
    url: '/settings/request-log',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/request-log'
*/
requestLog.url = (options?: RouteQueryOptions) => {
    return requestLog.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/request-log'
*/
requestLog.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: requestLog.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/request-log'
*/
requestLog.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: requestLog.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/developer'
*/
export const developer = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: developer.url(options),
    method: 'get',
})

developer.definition = {
    methods: ["get","head"],
    url: '/settings/developer',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/developer'
*/
developer.url = (options?: RouteQueryOptions) => {
    return developer.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/developer'
*/
developer.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: developer.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/developer'
*/
developer.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: developer.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/appearance'
*/
export const appearance = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: appearance.url(options),
    method: 'get',
})

appearance.definition = {
    methods: ["get","head"],
    url: '/settings/appearance',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/appearance'
*/
appearance.url = (options?: RouteQueryOptions) => {
    return appearance.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/appearance'
*/
appearance.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: appearance.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/appearance'
*/
appearance.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: appearance.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/services'
*/
export const services = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: services.url(options),
    method: 'get',
})

services.definition = {
    methods: ["get","head"],
    url: '/settings/services',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/services'
*/
services.url = (options?: RouteQueryOptions) => {
    return services.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/services'
*/
services.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: services.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/services'
*/
services.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: services.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/resources'
*/
export const resources = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: resources.url(options),
    method: 'get',
})

resources.definition = {
    methods: ["get","head"],
    url: '/settings/resources',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/resources'
*/
resources.url = (options?: RouteQueryOptions) => {
    return resources.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/resources'
*/
resources.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: resources.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/resources'
*/
resources.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: resources.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/storage'
*/
export const storage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: storage.url(options),
    method: 'get',
})

storage.definition = {
    methods: ["get","head"],
    url: '/settings/storage',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/storage'
*/
storage.url = (options?: RouteQueryOptions) => {
    return storage.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/storage'
*/
storage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: storage.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/storage'
*/
storage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: storage.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/health'
*/
export const health = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: health.url(options),
    method: 'get',
})

health.definition = {
    methods: ["get","head"],
    url: '/settings/health',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/health'
*/
health.url = (options?: RouteQueryOptions) => {
    return health.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/health'
*/
health.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: health.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/health'
*/
health.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: health.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/extensions'
*/
export const extensions = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: extensions.url(options),
    method: 'get',
})

extensions.definition = {
    methods: ["get","head"],
    url: '/settings/extensions',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/extensions'
*/
extensions.url = (options?: RouteQueryOptions) => {
    return extensions.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/extensions'
*/
extensions.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: extensions.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/extensions'
*/
extensions.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: extensions.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/domains/{domain}/store'
*/
export const store = (args: { domain: string | number } | [domain: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: store.url(args, options),
    method: 'get',
})

store.definition = {
    methods: ["get","head"],
    url: '/settings/domains/{domain}/store',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/domains/{domain}/store'
*/
store.url = (args: { domain: string | number } | [domain: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { domain: args }
    }

    if (Array.isArray(args)) {
        args = {
            domain: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        domain: args.domain,
    }

    return store.definition.url
            .replace('{domain}', parsedArgs.domain.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/domains/{domain}/store'
*/
store.get = (args: { domain: string | number } | [domain: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: store.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/domains/{domain}/store'
*/
store.head = (args: { domain: string | number } | [domain: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: store.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/machines'
*/
export const machines = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: machines.url(options),
    method: 'get',
})

machines.definition = {
    methods: ["get","head"],
    url: '/settings/machines',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/machines'
*/
machines.url = (options?: RouteQueryOptions) => {
    return machines.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/machines'
*/
machines.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: machines.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/machines'
*/
machines.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: machines.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/tunnels'
*/
export const tunnels = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: tunnels.url(options),
    method: 'get',
})

tunnels.definition = {
    methods: ["get","head"],
    url: '/settings/tunnels',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/tunnels'
*/
tunnels.url = (options?: RouteQueryOptions) => {
    return tunnels.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/tunnels'
*/
tunnels.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: tunnels.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/tunnels'
*/
tunnels.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: tunnels.url(options),
    method: 'head',
})

const settings = {
    systemLog: Object.assign(systemLog, systemLog956ac2),
    processes: Object.assign(processes, processes4c5c32),
    requestLog: Object.assign(requestLog, requestLog127614),
    developer: Object.assign(developer, developer),
    appearance: Object.assign(appearance, appearance),
    services: Object.assign(services, services11ad26),
    resources: Object.assign(resources, resources),
    storage: Object.assign(storage, storage),
    health: Object.assign(health, healthC4695b),
    domains: Object.assign(domains, domains),
    extensions: Object.assign(extensions, extensions47f2c8),
    store: Object.assign(store, store),
    machines: Object.assign(machines, machines39e471),
    tunnels: Object.assign(tunnels, tunnels),
}

export default settings