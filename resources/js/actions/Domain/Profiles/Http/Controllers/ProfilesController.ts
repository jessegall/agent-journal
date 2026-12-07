import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::index
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:17
* @route '/accounts/profiles'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/accounts/profiles',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::index
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:17
* @route '/accounts/profiles'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::index
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:17
* @route '/accounts/profiles'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::index
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:17
* @route '/accounts/profiles'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::index
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:17
* @route '/accounts/profiles'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::index
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:17
* @route '/accounts/profiles'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::index
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:17
* @route '/accounts/profiles'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profile
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:22
* @route '/accounts/profiles/{profile}'
*/
export const profile = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profile.url(args, options),
    method: 'get',
})

profile.definition = {
    methods: ["get","head"],
    url: '/accounts/profiles/{profile}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profile
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:22
* @route '/accounts/profiles/{profile}'
*/
profile.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return profile.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profile
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:22
* @route '/accounts/profiles/{profile}'
*/
profile.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profile.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profile
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:22
* @route '/accounts/profiles/{profile}'
*/
profile.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: profile.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profile
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:22
* @route '/accounts/profiles/{profile}'
*/
const profileForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: profile.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profile
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:22
* @route '/accounts/profiles/{profile}'
*/
profileForm.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: profile.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profile
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:22
* @route '/accounts/profiles/{profile}'
*/
profileForm.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: profile.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

profile.form = profileForm

const ProfilesController = { index, profile }

export default ProfilesController