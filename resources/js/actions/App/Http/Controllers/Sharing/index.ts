import SharingPagesController from './SharingPagesController'
import RevealShareLinkController from './RevealShareLinkController'
import RetryShareController from './RetryShareController'
import RevokeShareController from './RevokeShareController'
import ConfigureShareGatewayController from './ConfigureShareGatewayController'
import MakeShareGatewayDefaultController from './MakeShareGatewayDefaultController'
import DisableShareGatewayController from './DisableShareGatewayController'
import SharePreviewController from './SharePreviewController'
import CreateShareController from './CreateShareController'
import ApproveShareRequestController from './ApproveShareRequestController'
import RefreshShareScopeController from './RefreshShareScopeController'

const Sharing = {
    SharingPagesController: Object.assign(SharingPagesController, SharingPagesController),
    RevealShareLinkController: Object.assign(RevealShareLinkController, RevealShareLinkController),
    RetryShareController: Object.assign(RetryShareController, RetryShareController),
    RevokeShareController: Object.assign(RevokeShareController, RevokeShareController),
    ConfigureShareGatewayController: Object.assign(ConfigureShareGatewayController, ConfigureShareGatewayController),
    MakeShareGatewayDefaultController: Object.assign(MakeShareGatewayDefaultController, MakeShareGatewayDefaultController),
    DisableShareGatewayController: Object.assign(DisableShareGatewayController, DisableShareGatewayController),
    SharePreviewController: Object.assign(SharePreviewController, SharePreviewController),
    CreateShareController: Object.assign(CreateShareController, CreateShareController),
    ApproveShareRequestController: Object.assign(ApproveShareRequestController, ApproveShareRequestController),
    RefreshShareScopeController: Object.assign(RefreshShareScopeController, RefreshShareScopeController),
}

export default Sharing