import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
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
    update: Object.assign(update, update),
    reset: Object.assign(reset, reset),
}

export default settings