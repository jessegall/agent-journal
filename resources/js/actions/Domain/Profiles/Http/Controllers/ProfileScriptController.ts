import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\ProfileScriptController::__invoke
* @see domain/Profiles/src/Http/Controllers/ProfileScriptController.php:18
* @route '/scripts/{profile}'
*/
const ProfileScriptController = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ProfileScriptController.url(args, options),
    method: 'get',
})

ProfileScriptController.definition = {
    methods: ["get","head"],
    url: '/scripts/{profile}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Profiles\Http\Controllers\ProfileScriptController::__invoke
* @see domain/Profiles/src/Http/Controllers/ProfileScriptController.php:18
* @route '/scripts/{profile}'
*/
ProfileScriptController.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { profile: args }
    }

    if (Array.isArray(args)) {
        args = {
            profile: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
    }

    return ProfileScriptController.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\ProfileScriptController::__invoke
* @see domain/Profiles/src/Http/Controllers/ProfileScriptController.php:18
* @route '/scripts/{profile}'
*/
ProfileScriptController.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ProfileScriptController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfileScriptController::__invoke
* @see domain/Profiles/src/Http/Controllers/ProfileScriptController.php:18
* @route '/scripts/{profile}'
*/
ProfileScriptController.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ProfileScriptController.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfileScriptController::__invoke
* @see domain/Profiles/src/Http/Controllers/ProfileScriptController.php:18
* @route '/scripts/{profile}'
*/
const ProfileScriptControllerForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProfileScriptController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfileScriptController::__invoke
* @see domain/Profiles/src/Http/Controllers/ProfileScriptController.php:18
* @route '/scripts/{profile}'
*/
ProfileScriptControllerForm.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProfileScriptController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfileScriptController::__invoke
* @see domain/Profiles/src/Http/Controllers/ProfileScriptController.php:18
* @route '/scripts/{profile}'
*/
ProfileScriptControllerForm.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProfileScriptController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ProfileScriptController.form = ProfileScriptControllerForm

export default ProfileScriptController