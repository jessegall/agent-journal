import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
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
* @see Http/Controllers/SettingsController.php:16
* @route '/settings'
*/
settings.url = (options?: RouteQueryOptions) => {
    return settings.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings'
*/
settings.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings'
*/
settings.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: settings.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings'
*/
const settingsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings'
*/
settingsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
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
* @see Http/Controllers/SettingsController.php:16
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
* @see Http/Controllers/SettingsController.php:16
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
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}'
*/
serviceGroup.get = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: serviceGroup.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}'
*/
serviceGroup.head = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: serviceGroup.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}'
*/
const serviceGroupForm = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: serviceGroup.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}'
*/
serviceGroupForm.get = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: serviceGroup.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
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
* @see Http/Controllers/SettingsController.php:16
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
* @see Http/Controllers/SettingsController.php:16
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
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}/{service}'
*/
service.get = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: service.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}/{service}'
*/
service.head = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: service.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}/{service}'
*/
const serviceForm = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: service.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}/{service}'
*/
serviceForm.get = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: service.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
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
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/{section}'
*/
export const section = (args: { section: string | number } | [section: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: section.url(args, options),
    method: 'get',
})

section.definition = {
    methods: ["get","head"],
    url: '/settings/{section}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/{section}'
*/
section.url = (args: { section: string | number } | [section: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { section: args }
    }

    if (Array.isArray(args)) {
        args = {
            section: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        section: args.section,
    }

    return section.definition.url
            .replace('{section}', parsedArgs.section.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/{section}'
*/
section.get = (args: { section: string | number } | [section: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: section.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/{section}'
*/
section.head = (args: { section: string | number } | [section: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: section.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/{section}'
*/
const sectionForm = (args: { section: string | number } | [section: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/{section}'
*/
sectionForm.get = (args: { section: string | number } | [section: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/{section}'
*/
sectionForm.head = (args: { section: string | number } | [section: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

section.form = sectionForm

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see Http/Controllers/SaveSettingsPageController.php:23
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
* @see Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
save.url = (options?: RouteQueryOptions) => {
    return save.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
save.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
const saveForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
saveForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(options),
    method: 'post',
})

save.form = saveForm

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see Http/Controllers/ResetSettingsPageController.php:23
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
* @see Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
reset.url = (options?: RouteQueryOptions) => {
    return reset.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
reset.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reset.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
const resetForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reset.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
resetForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reset.url(options),
    method: 'post',
})

reset.form = resetForm

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see Http/Controllers/SwitchSettingsGroupPageController.php:24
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
* @see Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
switchMethod.url = (options?: RouteQueryOptions) => {
    return switchMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
switchMethod.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: switchMethod.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
const switchMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: switchMethod.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
switchMethodForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: switchMethod.url(options),
    method: 'post',
})

switchMethod.form = switchMethodForm

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see Http/Controllers/Setups/SetupsController.php:20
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
* @see Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
setups.url = (options?: RouteQueryOptions) => {
    return setups.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
setups.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: setups.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
setups.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: setups.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
const setupsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: setups.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
setupsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: setups.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see Http/Controllers/Setups/SetupsController.php:20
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
    section: Object.assign(section, section),
    save: Object.assign(save, save),
    reset: Object.assign(reset, reset),
    switch: Object.assign(switchMethod, switchMethod),
    setups: Object.assign(setups, setups),
}

export default settingsNamespace