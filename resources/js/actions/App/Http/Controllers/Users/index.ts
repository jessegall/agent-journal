import AddUserController from './AddUserController'
import ChangeUserRoleController from './ChangeUserRoleController'
import DeleteUserController from './DeleteUserController'
import JoinAsUserController from './JoinAsUserController'

const Users = {
    AddUserController: Object.assign(AddUserController, AddUserController),
    ChangeUserRoleController: Object.assign(ChangeUserRoleController, ChangeUserRoleController),
    DeleteUserController: Object.assign(DeleteUserController, DeleteUserController),
    JoinAsUserController: Object.assign(JoinAsUserController, JoinAsUserController),
}

export default Users