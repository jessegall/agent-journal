import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\OpenMachineSnapshotController::__invoke
* @route '/machines/snapshots'
*/
const OpenMachineSnapshotController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenMachineSnapshotController.url(options),
    method: 'post',
})

OpenMachineSnapshotController.definition = {
    methods: ["post"],
    url: '/machines/snapshots',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\OpenMachineSnapshotController::__invoke
* @route '/machines/snapshots'
*/
OpenMachineSnapshotController.url = (options?: RouteQueryOptions) => {
    return OpenMachineSnapshotController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\OpenMachineSnapshotController::__invoke
* @route '/machines/snapshots'
*/
OpenMachineSnapshotController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenMachineSnapshotController.url(options),
    method: 'post',
})

export default OpenMachineSnapshotController