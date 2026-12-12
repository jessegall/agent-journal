import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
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
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings/setups'
*/
setups.url = (options?: RouteQueryOptions) => {
    return setups.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings/setups'
*/
setups.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: setups.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings/setups'
*/
setups.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: setups.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings/setups'
*/
const setupsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: setups.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings/setups'
*/
setupsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: setups.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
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

/**
* @see \App\Http\Controllers\Settings\UpdateSettingController::__invoke
* @see Http/Controllers/Settings/UpdateSettingController.php:39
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
* @see Http/Controllers/Settings/UpdateSettingController.php:39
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
* @see Http/Controllers/Settings/UpdateSettingController.php:39
* @route '/settings/{setting}'
*/
update.post = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\UpdateSettingController::__invoke
* @see Http/Controllers/Settings/UpdateSettingController.php:39
* @route '/settings/{setting}'
*/
const updateForm = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\UpdateSettingController::__invoke
* @see Http/Controllers/Settings/UpdateSettingController.php:39
* @route '/settings/{setting}'
*/
updateForm.post = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, options),
    method: 'post',
})

update.form = updateForm

/**
* @see \App\Http\Controllers\Settings\ResetSettingController::__invoke
* @see Http/Controllers/Settings/ResetSettingController.php:32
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
* @see Http/Controllers/Settings/ResetSettingController.php:32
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
* @see Http/Controllers/Settings/ResetSettingController.php:32
* @route '/settings/{setting}/reset'
*/
reset.post = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reset.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\ResetSettingController::__invoke
* @see Http/Controllers/Settings/ResetSettingController.php:32
* @route '/settings/{setting}/reset'
*/
const resetForm = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reset.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\ResetSettingController::__invoke
* @see Http/Controllers/Settings/ResetSettingController.php:32
* @route '/settings/{setting}/reset'
*/
resetForm.post = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reset.url(args, options),
    method: 'post',
})

reset.form = resetForm

const settings = {
    setups: Object.assign(setups, setups),
    update: Object.assign(update, update),
    reset: Object.assign(reset, reset),
}

export default settings