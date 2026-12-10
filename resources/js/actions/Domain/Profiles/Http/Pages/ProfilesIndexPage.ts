import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Pages\ProfilesIndexPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfilesIndexPage.php:30
* @route '/profiles'
*/
const ProfilesIndexPage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ProfilesIndexPage.url(options),
    method: 'get',
})

ProfilesIndexPage.definition = {
    methods: ["get","head"],
    url: '/profiles',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Profiles\Http\Pages\ProfilesIndexPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfilesIndexPage.php:30
* @route '/profiles'
*/
ProfilesIndexPage.url = (options?: RouteQueryOptions) => {
    return ProfilesIndexPage.definition.url + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Pages\ProfilesIndexPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfilesIndexPage.php:30
* @route '/profiles'
*/
ProfilesIndexPage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ProfilesIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Pages\ProfilesIndexPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfilesIndexPage.php:30
* @route '/profiles'
*/
ProfilesIndexPage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ProfilesIndexPage.url(options),
    method: 'head',
})

/**
* @see \Domain\Profiles\Http\Pages\ProfilesIndexPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfilesIndexPage.php:30
* @route '/profiles'
*/
const ProfilesIndexPageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProfilesIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Pages\ProfilesIndexPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfilesIndexPage.php:30
* @route '/profiles'
*/
ProfilesIndexPageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProfilesIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Pages\ProfilesIndexPage::__invoke
* @see domain/Profiles/src/Http/Pages/ProfilesIndexPage.php:30
* @route '/profiles'
*/
ProfilesIndexPageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProfilesIndexPage.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ProfilesIndexPage.form = ProfilesIndexPageForm

export default ProfilesIndexPage