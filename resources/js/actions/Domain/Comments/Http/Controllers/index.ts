import PostCommentController from './PostCommentController'
import ListCommentsController from './ListCommentsController'
import CommentLocationController from './CommentLocationController'

const Controllers = {
    PostCommentController: Object.assign(PostCommentController, PostCommentController),
    ListCommentsController: Object.assign(ListCommentsController, ListCommentsController),
    CommentLocationController: Object.assign(CommentLocationController, CommentLocationController),
}

export default Controllers