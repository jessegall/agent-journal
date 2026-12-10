import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\Pages\EditDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/EditDraftPageController.php:21
* @route '/scripts/{profile}/draft/edit'
*/
const EditDraftPageController = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: EditDraftPageController.url(args, options),
    method: 'post',
})

EditDraftPageController.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/edit',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\EditDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/EditDraftPageController.php:21
* @route '/scripts/{profile}/draft/edit'
*/
EditDraftPageController.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return EditDraftPageController.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\EditDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/EditDraftPageController.php:21
* @route '/scripts/{profile}/draft/edit'
*/
EditDraftPageController.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: EditDraftPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\EditDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/EditDraftPageController.php:21
* @route '/scripts/{profile}/draft/edit'
*/
const EditDraftPageControllerForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: EditDraftPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\EditDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/EditDraftPageController.php:21
* @route '/scripts/{profile}/draft/edit'
*/
EditDraftPageControllerForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: EditDraftPageController.url(args, options),
    method: 'post',
})

EditDraftPageController.form = EditDraftPageControllerForm

export default EditDraftPageController