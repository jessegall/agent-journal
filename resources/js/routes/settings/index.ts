import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings'
*/
export const settings = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: settings.url(options),
    method: 'get',
})

settings.definition = {
    methods: ["get","head"],
    url: '/settings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings'
*/
settings.url = (options?: RouteQueryOptions) => {
    return settings.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings'
*/
settings.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings'
*/
settings.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: settings.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings'
*/
const settingsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings'
*/
settingsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings'
*/
settingsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

settings.form = settingsForm

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}'
*/
export const serviceGroup = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: serviceGroup.url(args, options),
    method: 'get',
})

serviceGroup.definition = {
    methods: ["get","head"],
    url: '/settings/services/{group}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}'
*/
serviceGroup.url = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { group: args }
    }

    if (Array.isArray(args)) {
        args = {
            group: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        group: args.group,
    }

    return serviceGroup.definition.url
            .replace('{group}', parsedArgs.group.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}'
*/
serviceGroup.get = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: serviceGroup.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}'
*/
serviceGroup.head = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: serviceGroup.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}'
*/
const serviceGroupForm = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: serviceGroup.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}'
*/
serviceGroupForm.get = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: serviceGroup.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}'
*/
serviceGroupForm.head = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: serviceGroup.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

serviceGroup.form = serviceGroupForm

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}/{service}'
*/
export const service = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: service.url(args, options),
    method: 'get',
})

service.definition = {
    methods: ["get","head"],
    url: '/settings/services/{group}/{service}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}/{service}'
*/
service.url = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            group: args[0],
            service: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        group: args.group,
        service: args.service,
    }

    return service.definition.url
            .replace('{group}', parsedArgs.group.toString())
            .replace('{service}', parsedArgs.service.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}/{service}'
*/
service.get = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: service.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}/{service}'
*/
service.head = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: service.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}/{service}'
*/
const serviceForm = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: service.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}/{service}'
*/
serviceForm.get = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: service.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}/{service}'
*/
serviceForm.head = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: service.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

service.form = serviceForm

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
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
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services'
*/
services.url = (options?: RouteQueryOptions) => {
    return services.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services'
*/
services.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: services.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services'
*/
services.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: services.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services'
*/
const servicesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: services.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services'
*/
servicesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: services.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services'
*/
servicesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: services.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

services.form = servicesForm

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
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
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/request-log'
*/
requestLog.url = (options?: RouteQueryOptions) => {
    return requestLog.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/request-log'
*/
requestLog.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: requestLog.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/request-log'
*/
requestLog.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: requestLog.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/request-log'
*/
const requestLogForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: requestLog.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/request-log'
*/
requestLogForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: requestLog.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/request-log'
*/
requestLogForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: requestLog.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

requestLog.form = requestLogForm

/**
* @see \App\Http\Controllers\RequestLogEntryPageController::__invoke
* @see app/Http/Controllers/RequestLogEntryPageController.php:15
* @route '/settings/request-log/{entry}'
*/
export const requestEntry = (args: { entry: string | number } | [entry: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: requestEntry.url(args, options),
    method: 'get',
})

requestEntry.definition = {
    methods: ["get","head"],
    url: '/settings/request-log/{entry}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RequestLogEntryPageController::__invoke
* @see app/Http/Controllers/RequestLogEntryPageController.php:15
* @route '/settings/request-log/{entry}'
*/
requestEntry.url = (args: { entry: string | number } | [entry: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { entry: args }
    }

    if (Array.isArray(args)) {
        args = {
            entry: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        entry: args.entry,
    }

    return requestEntry.definition.url
            .replace('{entry}', parsedArgs.entry.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RequestLogEntryPageController::__invoke
* @see app/Http/Controllers/RequestLogEntryPageController.php:15
* @route '/settings/request-log/{entry}'
*/
requestEntry.get = (args: { entry: string | number } | [entry: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: requestEntry.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RequestLogEntryPageController::__invoke
* @see app/Http/Controllers/RequestLogEntryPageController.php:15
* @route '/settings/request-log/{entry}'
*/
requestEntry.head = (args: { entry: string | number } | [entry: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: requestEntry.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RequestLogEntryPageController::__invoke
* @see app/Http/Controllers/RequestLogEntryPageController.php:15
* @route '/settings/request-log/{entry}'
*/
const requestEntryForm = (args: { entry: string | number } | [entry: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: requestEntry.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RequestLogEntryPageController::__invoke
* @see app/Http/Controllers/RequestLogEntryPageController.php:15
* @route '/settings/request-log/{entry}'
*/
requestEntryForm.get = (args: { entry: string | number } | [entry: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: requestEntry.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RequestLogEntryPageController::__invoke
* @see app/Http/Controllers/RequestLogEntryPageController.php:15
* @route '/settings/request-log/{entry}'
*/
requestEntryForm.head = (args: { entry: string | number } | [entry: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: requestEntry.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

requestEntry.form = requestEntryForm

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/system'
*/
export const system = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: system.url(options),
    method: 'get',
})

system.definition = {
    methods: ["get","head"],
    url: '/settings/system',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/system'
*/
system.url = (options?: RouteQueryOptions) => {
    return system.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/system'
*/
system.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: system.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/system'
*/
system.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: system.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/system'
*/
const systemForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: system.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/system'
*/
systemForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: system.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/system'
*/
systemForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: system.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

system.form = systemForm

/**
* @see \App\Http\Controllers\FactoryResetController::__invoke
* @see app/Http/Controllers/FactoryResetController.php:21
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
* @see \App\Http\Controllers\FactoryResetController::__invoke
* @see app/Http/Controllers/FactoryResetController.php:21
* @route '/settings/factory-reset'
*/
factoryReset.url = (options?: RouteQueryOptions) => {
    return factoryReset.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\FactoryResetController::__invoke
* @see app/Http/Controllers/FactoryResetController.php:21
* @route '/settings/factory-reset'
*/
factoryReset.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: factoryReset.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\FactoryResetController::__invoke
* @see app/Http/Controllers/FactoryResetController.php:21
* @route '/settings/factory-reset'
*/
const factoryResetForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: factoryReset.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\FactoryResetController::__invoke
* @see app/Http/Controllers/FactoryResetController.php:21
* @route '/settings/factory-reset'
*/
factoryResetForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: factoryReset.url(options),
    method: 'post',
})

factoryReset.form = factoryResetForm

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/{settingGroup}'
*/
export const group = (args: { settingGroup: string | number } | [settingGroup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: group.url(args, options),
    method: 'get',
})

group.definition = {
    methods: ["get","head"],
    url: '/settings/{settingGroup}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/{settingGroup}'
*/
group.url = (args: { settingGroup: string | number } | [settingGroup: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { settingGroup: args }
    }

    if (Array.isArray(args)) {
        args = {
            settingGroup: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        settingGroup: args.settingGroup,
    }

    return group.definition.url
            .replace('{settingGroup}', parsedArgs.settingGroup.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/{settingGroup}'
*/
group.get = (args: { settingGroup: string | number } | [settingGroup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: group.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/{settingGroup}'
*/
group.head = (args: { settingGroup: string | number } | [settingGroup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: group.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/{settingGroup}'
*/
const groupForm = (args: { settingGroup: string | number } | [settingGroup: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: group.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/{settingGroup}'
*/
groupForm.get = (args: { settingGroup: string | number } | [settingGroup: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: group.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/{settingGroup}'
*/
groupForm.head = (args: { settingGroup: string | number } | [settingGroup: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: group.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

group.form = groupForm

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see app/Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
export const save = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(options),
    method: 'post',
})

save.definition = {
    methods: ["post"],
    url: '/settings/save',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see app/Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
save.url = (options?: RouteQueryOptions) => {
    return save.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see app/Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
save.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see app/Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
const saveForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see app/Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
saveForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(options),
    method: 'post',
})

save.form = saveForm

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see app/Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
export const reset = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reset.url(options),
    method: 'post',
})

reset.definition = {
    methods: ["post"],
    url: '/settings/reset',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see app/Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
reset.url = (options?: RouteQueryOptions) => {
    return reset.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see app/Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
reset.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reset.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see app/Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
const resetForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reset.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see app/Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
resetForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reset.url(options),
    method: 'post',
})

reset.form = resetForm

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see app/Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
export const switchMethod = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: switchMethod.url(options),
    method: 'post',
})

switchMethod.definition = {
    methods: ["post"],
    url: '/settings/switch',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see app/Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
switchMethod.url = (options?: RouteQueryOptions) => {
    return switchMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see app/Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
switchMethod.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: switchMethod.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see app/Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
const switchMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: switchMethod.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see app/Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
switchMethodForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: switchMethod.url(options),
    method: 'post',
})

switchMethod.form = switchMethodForm

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see app/Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
export const setups = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: setups.url(options),
    method: 'get',
})

setups.definition = {
    methods: ["get","head"],
    url: '/settings/setups',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see app/Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
setups.url = (options?: RouteQueryOptions) => {
    return setups.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see app/Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
setups.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: setups.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see app/Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
setups.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: setups.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see app/Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
const setupsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: setups.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see app/Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
setupsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: setups.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see app/Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
setupsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: setups.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

setups.form = setupsForm

const settingsNamespace = {
    settings: Object.assign(settings, settings),
    serviceGroup: Object.assign(serviceGroup, serviceGroup),
    service: Object.assign(service, service),
    services: Object.assign(services, services),
    requestLog: Object.assign(requestLog, requestLog),
    requestEntry: Object.assign(requestEntry, requestEntry),
    system: Object.assign(system, system),
    factoryReset: Object.assign(factoryReset, factoryReset),
    group: Object.assign(group, group),
    save: Object.assign(save, save),
    reset: Object.assign(reset, reset),
    switch: Object.assign(switchMethod, switchMethod),
    setups: Object.assign(setups, setups),
}

export default settingsNamespace