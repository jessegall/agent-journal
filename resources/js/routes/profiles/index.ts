import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Profiles\Http\Pages\ProfilesIndexPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfilesIndexPage.php:30
* @route '/profiles'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/profiles',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Profiles\Http\Pages\ProfilesIndexPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfilesIndexPage.php:30
* @route '/profiles'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Pages\ProfilesIndexPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfilesIndexPage.php:30
* @route '/profiles'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Pages\ProfilesIndexPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfilesIndexPage.php:30
* @route '/profiles'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Profiles\Http\Pages\ProfilesIndexPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfilesIndexPage.php:30
* @route '/profiles'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Pages\ProfilesIndexPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfilesIndexPage.php:30
* @route '/profiles'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Pages\ProfilesIndexPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfilesIndexPage.php:30
* @route '/profiles'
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
* @see \Domain\Profiles\Http\Pages\ProfileShowPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfileShowPage.php:30
* @route '/profiles/{profile}'
*/
export const show = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/profiles/{profile}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Profiles\Http\Pages\ProfileShowPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfileShowPage.php:30
* @route '/profiles/{profile}'
*/
show.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return show.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Pages\ProfileShowPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfileShowPage.php:30
* @route '/profiles/{profile}'
*/
show.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Pages\ProfileShowPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfileShowPage.php:30
* @route '/profiles/{profile}'
*/
show.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Profiles\Http\Pages\ProfileShowPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfileShowPage.php:30
* @route '/profiles/{profile}'
*/
const showForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Pages\ProfileShowPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfileShowPage.php:30
* @route '/profiles/{profile}'
*/
showForm.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Pages\ProfileShowPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfileShowPage.php:30
* @route '/profiles/{profile}'
*/
showForm.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

const profiles = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
}

export default profiles