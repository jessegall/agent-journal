import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\ResetSettingController::__invoke
* @see app/Http/Controllers/Settings/ResetSettingController.php:32
* @route '/settings/{setting}/reset'
*/
const ResetSettingController = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ResetSettingController.url(args, options),
    method: 'post',
})

ResetSettingController.definition = {
    methods: ["post"],
    url: '/settings/{setting}/reset',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\ResetSettingController::__invoke
* @see app/Http/Controllers/Settings/ResetSettingController.php:32
* @route '/settings/{setting}/reset'
*/
ResetSettingController.url = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ResetSettingController.definition.url
            .replace('{setting}', parsedArgs.setting.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\ResetSettingController::__invoke
* @see app/Http/Controllers/Settings/ResetSettingController.php:32
* @route '/settings/{setting}/reset'
*/
ResetSettingController.post = (args: { setting: string | number } | [setting: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ResetSettingController.url(args, options),
    method: 'post',
})

export default ResetSettingController