import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
import systemLog956ac2 from './system-log'
import requestLog127614 from './request-log'
import services11ad26 from './services'
import domains from './domains'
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
* @route '/settings/users'
*/
export const users = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: users.url(options),
    method: 'get',
})

users.definition = {
    methods: ["get","head"],
    url: '/settings/users',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/users'
*/
users.url = (options?: RouteQueryOptions) => {
    return users.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/users'
*/
users.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: users.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/users'
*/
users.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: users.url(options),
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

const settings = {
    systemLog: Object.assign(systemLog, systemLog956ac2),
    requestLog: Object.assign(requestLog, requestLog127614),
    developer: Object.assign(developer, developer),
    users: Object.assign(users, users),
    services: Object.assign(services, services11ad26),
    domains: Object.assign(domains, domains),
    store: Object.assign(store, store),
}

export default settings