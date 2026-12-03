import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ProfilesController::__invoke
* @see app/Http/Controllers/ProfilesController.php:20
* @route '/accounts/profiles'
*/
const ProfilesControllerf00f2f6117326e1887013ece2da0083a = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ProfilesControllerf00f2f6117326e1887013ece2da0083a.url(options),
    method: 'get',
})

ProfilesControllerf00f2f6117326e1887013ece2da0083a.definition = {
    methods: ["get","head"],
    url: '/accounts/profiles',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ProfilesController::__invoke
* @see app/Http/Controllers/ProfilesController.php:20
* @route '/accounts/profiles'
*/
ProfilesControllerf00f2f6117326e1887013ece2da0083a.url = (options?: RouteQueryOptions) => {
    return ProfilesControllerf00f2f6117326e1887013ece2da0083a.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ProfilesController::__invoke
* @see app/Http/Controllers/ProfilesController.php:20
* @route '/accounts/profiles'
*/
ProfilesControllerf00f2f6117326e1887013ece2da0083a.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ProfilesControllerf00f2f6117326e1887013ece2da0083a.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ProfilesController::__invoke
* @see app/Http/Controllers/ProfilesController.php:20
* @route '/accounts/profiles'
*/
ProfilesControllerf00f2f6117326e1887013ece2da0083a.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ProfilesControllerf00f2f6117326e1887013ece2da0083a.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ProfilesController::__invoke
* @see app/Http/Controllers/ProfilesController.php:20
* @route '/accounts/profiles'
*/
const ProfilesControllerf00f2f6117326e1887013ece2da0083aForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProfilesControllerf00f2f6117326e1887013ece2da0083a.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ProfilesController::__invoke
* @see app/Http/Controllers/ProfilesController.php:20
* @route '/accounts/profiles'
*/
ProfilesControllerf00f2f6117326e1887013ece2da0083aForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProfilesControllerf00f2f6117326e1887013ece2da0083a.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ProfilesController::__invoke
* @see app/Http/Controllers/ProfilesController.php:20
* @route '/accounts/profiles'
*/
ProfilesControllerf00f2f6117326e1887013ece2da0083aForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProfilesControllerf00f2f6117326e1887013ece2da0083a.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ProfilesControllerf00f2f6117326e1887013ece2da0083a.form = ProfilesControllerf00f2f6117326e1887013ece2da0083aForm
/**
* @see \App\Http\Controllers\ProfilesController::__invoke
* @see app/Http/Controllers/ProfilesController.php:20
* @route '/accounts/profiles/{profile}'
*/
const ProfilesControlleracc427b26a49b99426b463431a9daa02 = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ProfilesControlleracc427b26a49b99426b463431a9daa02.url(args, options),
    method: 'get',
})

ProfilesControlleracc427b26a49b99426b463431a9daa02.definition = {
    methods: ["get","head"],
    url: '/accounts/profiles/{profile}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ProfilesController::__invoke
* @see app/Http/Controllers/ProfilesController.php:20
* @route '/accounts/profiles/{profile}'
*/
ProfilesControlleracc427b26a49b99426b463431a9daa02.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ProfilesControlleracc427b26a49b99426b463431a9daa02.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ProfilesController::__invoke
* @see app/Http/Controllers/ProfilesController.php:20
* @route '/accounts/profiles/{profile}'
*/
ProfilesControlleracc427b26a49b99426b463431a9daa02.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ProfilesControlleracc427b26a49b99426b463431a9daa02.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ProfilesController::__invoke
* @see app/Http/Controllers/ProfilesController.php:20
* @route '/accounts/profiles/{profile}'
*/
ProfilesControlleracc427b26a49b99426b463431a9daa02.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ProfilesControlleracc427b26a49b99426b463431a9daa02.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ProfilesController::__invoke
* @see app/Http/Controllers/ProfilesController.php:20
* @route '/accounts/profiles/{profile}'
*/
const ProfilesControlleracc427b26a49b99426b463431a9daa02Form = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProfilesControlleracc427b26a49b99426b463431a9daa02.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ProfilesController::__invoke
* @see app/Http/Controllers/ProfilesController.php:20
* @route '/accounts/profiles/{profile}'
*/
ProfilesControlleracc427b26a49b99426b463431a9daa02Form.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProfilesControlleracc427b26a49b99426b463431a9daa02.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ProfilesController::__invoke
* @see app/Http/Controllers/ProfilesController.php:20
* @route '/accounts/profiles/{profile}'
*/
ProfilesControlleracc427b26a49b99426b463431a9daa02Form.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProfilesControlleracc427b26a49b99426b463431a9daa02.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ProfilesControlleracc427b26a49b99426b463431a9daa02.form = ProfilesControlleracc427b26a49b99426b463431a9daa02Form

/**
* Multiple routes resolve to \App\Http\Controllers\ProfilesController::ProfilesController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `ProfilesController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const ProfilesController = {
    '/accounts/profiles': ProfilesControllerf00f2f6117326e1887013ece2da0083a,
    '/accounts/profiles/{profile}': ProfilesControlleracc427b26a49b99426b463431a9daa02,
}

export default ProfilesController