import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\RevokeShellPermissionsPageController::__invoke
* @see app/Http/Controllers/RevokeShellPermissionsPageController.php:16
* @route '/processes/permissions/revocation'
*/
const RevokeShellPermissionsPageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RevokeShellPermissionsPageController.url(options),
    method: 'post',
})

RevokeShellPermissionsPageController.definition = {
    methods: ["post"],
    url: '/processes/permissions/revocation',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RevokeShellPermissionsPageController::__invoke
* @see app/Http/Controllers/RevokeShellPermissionsPageController.php:16
* @route '/processes/permissions/revocation'
*/
RevokeShellPermissionsPageController.url = (options?: RouteQueryOptions) => {
    return RevokeShellPermissionsPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RevokeShellPermissionsPageController::__invoke
* @see app/Http/Controllers/RevokeShellPermissionsPageController.php:16
* @route '/processes/permissions/revocation'
*/
RevokeShellPermissionsPageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RevokeShellPermissionsPageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RevokeShellPermissionsPageController::__invoke
* @see app/Http/Controllers/RevokeShellPermissionsPageController.php:16
* @route '/processes/permissions/revocation'
*/
const RevokeShellPermissionsPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RevokeShellPermissionsPageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RevokeShellPermissionsPageController::__invoke
* @see app/Http/Controllers/RevokeShellPermissionsPageController.php:16
* @route '/processes/permissions/revocation'
*/
RevokeShellPermissionsPageControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RevokeShellPermissionsPageController.url(options),
    method: 'post',
})

RevokeShellPermissionsPageController.form = RevokeShellPermissionsPageControllerForm

export default RevokeShellPermissionsPageController