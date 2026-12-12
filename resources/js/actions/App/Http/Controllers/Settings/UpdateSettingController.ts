import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\UpdateSettingController::__invoke
* @see Http/Controllers/Settings/UpdateSettingController.php:39
* @route '/settings/{setting}'
*/
const UpdateSettingController = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateSettingController.url(args, options),
    method: 'post',
})

UpdateSettingController.definition = {
    methods: ["post"],
    url: '/settings/{setting}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\UpdateSettingController::__invoke
* @see Http/Controllers/Settings/UpdateSettingController.php:39
* @route '/settings/{setting}'
*/
UpdateSettingController.url = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return UpdateSettingController.definition.url
            .replace('{setting}', parsedArgs.setting.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\UpdateSettingController::__invoke
* @see Http/Controllers/Settings/UpdateSettingController.php:39
* @route '/settings/{setting}'
*/
UpdateSettingController.post = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateSettingController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\UpdateSettingController::__invoke
* @see Http/Controllers/Settings/UpdateSettingController.php:39
* @route '/settings/{setting}'
*/
const UpdateSettingControllerForm = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateSettingController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\UpdateSettingController::__invoke
* @see Http/Controllers/Settings/UpdateSettingController.php:39
* @route '/settings/{setting}'
*/
UpdateSettingControllerForm.post = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateSettingController.url(args, options),
    method: 'post',
})

UpdateSettingController.form = UpdateSettingControllerForm

export default UpdateSettingController