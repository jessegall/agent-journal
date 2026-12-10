import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Pages\ProfileShowPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfileShowPage.php:30
* @route '/profiles/{profile}'
*/
const ProfileShowPage = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ProfileShowPage.url(args, options),
    method: 'get',
})

ProfileShowPage.definition = {
    methods: ["get","head"],
    url: '/profiles/{profile}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Profiles\Http\Pages\ProfileShowPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfileShowPage.php:30
* @route '/profiles/{profile}'
*/
ProfileShowPage.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ProfileShowPage.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Pages\ProfileShowPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfileShowPage.php:30
* @route '/profiles/{profile}'
*/
ProfileShowPage.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ProfileShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Pages\ProfileShowPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfileShowPage.php:30
* @route '/profiles/{profile}'
*/
ProfileShowPage.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ProfileShowPage.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Profiles\Http\Pages\ProfileShowPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfileShowPage.php:30
* @route '/profiles/{profile}'
*/
const ProfileShowPageForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProfileShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Pages\ProfileShowPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfileShowPage.php:30
* @route '/profiles/{profile}'
*/
ProfileShowPageForm.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProfileShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Pages\ProfileShowPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfileShowPage.php:30
* @route '/profiles/{profile}'
*/
ProfileShowPageForm.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProfileShowPage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ProfileShowPage.form = ProfileShowPageForm

export default ProfileShowPage