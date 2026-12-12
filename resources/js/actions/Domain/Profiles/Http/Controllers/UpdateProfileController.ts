import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\UpdateProfileController::__invoke
* @see domain/Profiles/src/Http/Controllers/UpdateProfileController.php:32
* @route '/profiles/{profile}'
*/
const UpdateProfileController = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateProfileController.url(args, options),
    method: 'post',
})

UpdateProfileController.definition = {
    methods: ["post"],
    url: '/profiles/{profile}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\UpdateProfileController::__invoke
* @see domain/Profiles/src/Http/Controllers/UpdateProfileController.php:32
* @route '/profiles/{profile}'
*/
UpdateProfileController.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return UpdateProfileController.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\UpdateProfileController::__invoke
* @see domain/Profiles/src/Http/Controllers/UpdateProfileController.php:32
* @route '/profiles/{profile}'
*/
UpdateProfileController.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateProfileController.url(args, options),
    method: 'post',
})

export default UpdateProfileController