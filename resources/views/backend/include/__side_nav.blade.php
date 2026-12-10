<div id="bodyOverlay" class="w-screen h-screen fixed top-0 bg-slate-900 bg-opacity-50 backdrop-blur-sm z-10 hidden"></div>
<div class="logo-segment">
    <a class="flex items-center" href="{{ route('admin.dashboard') }}">
        <img src="{{ getFilteredPath(setting('site_mobile_logo', 'theme'), 'fallback/branding/mobile-admin-logo.png') }}"
            class="black_logo h-8" alt="logo">
        <img src="{{ getFilteredPath(setting('site_mobile_logo_light', 'theme'), 'fallback/branding/mobile-admin-logo.png') }}"
            class="white_logo h-8" alt="logo">
        <span class="logo-title ltr:ml-3 rtl:mr-3 text-xl font-Inter font-medium text-white">
            {{ __('Backoffice') }}
        </span>
    </a>
    <!-- Sidebar Type Button -->
    <button class="sidebarCloseIcon text-2xl header-text-color">
        <iconify-icon icon="clarity:window-close-line"></iconify-icon>
    </button>
</div>
<div id="nav_shadow"
    class="nav_shadow h-[60px] absolute top-[80px] nav-shadow z-[1] w-full transition-all duration-200 pointer-events-none opacity-0">
</div>
<div class="sidebar-menus py-2 px-4 h-[calc(100%-96px)] overflow-y-auto z-50" id="sidebar_menus">
    <ul class="sidebar-menu flex flex-column mt-3">
        <li>
            <a href="{{ route('admin.dashboard') }}" class="navItem {{ isActive('admin.dashboard') }}">
                <span class="flex items-center">
                    <iconify-icon class="nav-icon" icon="lucide:layout-dashboard"></iconify-icon>
                    <span>{{ __('Dashboard') }}</span>
                </span>
            </a>
        </li>
        {{-- *************************************************************  Customer Management ********************************************************* --}}
        @canany(['customer-list', 'customer-mail-send'])
            <li class="side-nav-item side-nav-dropdown {{ isActive(['admin.user*', 'admin.notification*']) }}">
                <a href="javascript:void(0);" class="navItem">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="lucide:users"></iconify-icon>
                        <span>{{ __('Customers') }}</span>
                    </span>
                    <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                </a>
                <ul class="sidebar-submenu">
                    @canany(['customer-list'])
                        <li>
                            <a href="{{ route('admin.user.index') }}" class="{{ isActive('admin.user.index') }}">
                                {{ __('All Customers') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.user.active') }}" class="{{ isActive('admin.user.active') }}">
                                {{ __('Active Customers') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.user.disabled') }}" class="{{ isActive('admin.user.disabled') }}">
                                {{ __('Disabled Customers') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.user.gracePeriodUsers') }}"
                                class="{{ isActive('admin.user.gracePeriodUsers') }}">
                                {{ __('Grace Period Customers') }}
                            </a>
                        </li>
                    @endcanany
                    @can('customer-mail-send')
                        <li>
                            <a href="{{ route('admin.user.mail-send.all') }}"
                                class="{{ isActive('admin.user.mail-send.all') }}">
                                {{ __('Send Email to all') }}
                            </a>
                        </li>
                    @endcan

                </ul>
            </li>
            @endcanany
             @can('company-form-list')
            <li class="side-nav-item side-nav-dropdown {{ isActive(['admin.company-form-submissions.*']) }}">
                <a href="javascript:void(0);" class="navItem">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="lucide:building-2"></iconify-icon>
                        <span>{{ __('Company Forms') }}</span>
                    </span>
                    <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                </a>
                <ul class="sidebar-submenu">
                    <li>
                        <a href="{{ route('admin.company-form-submissions.pending') }}" class="{{ isActive('admin.company-form-submissions.pending') }}">
                            {{ __('Pending') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.company-form-submissions.approved') }}" class="{{ isActive('admin.company-form-submissions.approved') }}">
                            {{ __('Approved') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.company-form-submissions.rejected') }}" class="{{ isActive('admin.company-form-submissions.rejected') }}">
                            {{ __('Rejected') }}
                        </a>
                    </li>
                </ul>
            </li>
        @endcan
           @can('branches-form-list')
            <li class="side-nav-item side-nav-dropdown {{ isActive(['admin.branch-form-submissions.*']) }}">
                <a href="javascript:void(0);" class="navItem">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="lucide:clipboard-list"></iconify-icon>
                        <span>{{ __('Branches Forms') }}</span>
                    </span>
                    <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                </a>
                <ul class="sidebar-submenu">
                    <li>
                        <a href="{{ route('admin.branch-form-submissions.pending') }}" class="{{ isActive('admin.branch-form-submissions.pending') }}">
                            {{ __('Pending') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.branch-form-submissions.approved') }}" class="{{ isActive('admin.branch-form-submissions.approved') }}">
                            {{ __('Approved') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.branch-form-submissions.rejected') }}" class="{{ isActive('admin.branch-form-submissions.rejected') }}">
                            {{ __('Rejected') }}
                        </a>
                    </li>
                </ul>
            </li>
        @endcan
       
        @canany(['lead-list', 'deal-list'])
            <li class="side-nav-item side-nav-dropdown {{ isActive(['admin.user*', 'admin.notification*']) }}">
                <a href="javascript:void(0);" class="navItem">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="mdi:leads-outline"></iconify-icon>
                        <span>{{ __('Leads') }}</span>
                    </span>
                    <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                </a>
                <ul class="sidebar-submenu">
                    @can('lead-list')
                        <li>
                            <a href="{{ route('admin.lead.index') }}" class="{{ isActive('admin.lead.index') }}">
                                {{ __('Lead Contact') }}
                            </a>
                        </li>
                    @endcan
                    @can('deal-list')
                        <li>
                            <a href="{{ route('admin.deal.index') }}" class="">
                                {{ __('Deals') }}
                            </a>
                        </li>
                    @endcan
                </ul>
            </li>
        @endcanany
        {{-- *************************************************************  Essentials ********************************************************* --}}
        @canany(['deposit-list', 'withdraw-list', 'target-manage', 'referral-create', 'referral-list', 'referral-edit',
            'referral-delete', 'ranking-list', 'ranking-create', 'ranking-edit'])
            @canany(['deposit-list'])
                <li class="{{ isActive(['admin.deposit*']) }}">
                    <a href="javascript:void(0);" class="navItem">
                        <span class="flex items-center">
                            <iconify-icon class="nav-icon" icon="lucide:arrow-down-circle"></iconify-icon>
                            <span>{{ __('Deposits') }}</span>
                        </span>
                        <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                    </a>
                    <ul class="sidebar-submenu">
                        @can('deposit-add')
                            <li class="">
                                <a href="{{ route('admin.deposit.add') }}" class="{{ isActive('admin.deposit.add') }}">
                                    {{ __('Add Deposit') }}
                                </a>
                            </li>
                        @endcan
                        @canany(['deposit-list'])
                            <li class="">
                                <a href="{{ route('admin.deposit.manual.pending') }}"
                                    class="{{ isActive('admin.deposit.manual.pending') }}">
                                    {{ __('Pending Deposits') }}
                                </a>
                            </li>
                            <li class="">
                                <a href="{{ route('admin.deposit.history') }}" class="{{ isActive('admin.deposit.history') }}">
                                    {{ __('Deposit History') }}
                                </a>
                            </li>
                        @endcanany
                        @can('deposit-voucher-list')
                            <li class="">
                                <a href="{{ route('admin.deposit-vouchers.index') }}"
                                    class="{{ isActive('admin.deposit-vouchers*') }}">
                                    {{ __('Deposit Vouchers') }}
                                </a>
                            </li>
                        @endcan
                    </ul>
                </li>
            @endcanany

            @canany(['withdraw-list'])
                <li class="{{ isActive(['admin.withdraw*']) }}">
                    <a href="javascript:void(0);" class="navItem">
                        <span class="flex items-center">
                            <iconify-icon class="nav-icon" icon="lucide:landmark"></iconify-icon>
                            <span>{{ __('Withdraw') }}</span>
                        </span>
                        <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                    </a>
                    <ul class="sidebar-submenu">
                        @can('withdraw-add')
                            <li class="">
                                <a href="{{ route('admin.withdraw.add') }}" class="{{ isActive('admin.withdraw.add') }}">
                                    {{ __('Add Withdraw') }}
                                </a>
                            </li>
                        @endcan
                        @can('withdraw-list')
                            <li class="">
                                <a href="{{ route('admin.withdraw.pending') }}" class="{{ isActive('admin.withdraw.pending') }}">
                                    {{ __('Pending Withdraws') }}
                                </a>
                            </li>
                            <li class="">
                                <a href="{{ route('admin.withdraw.history') }}" class="{{ isActive('admin.withdraw.history') }}">
                                    {{ __('Withdraw History') }}
                                </a>
                            </li>
                        @endcan
                    </ul>
                </li>
            @endcanany

            @canany(['withdraw-account-pending', 'withdraw-account-approve', 'withdraw-account-rejected'])
                <li class="{{ isActive(['admin.withdraw.approved.accounts', 'admin.withdraw.rejected.accounts']) }}">
                    <a href="javascript:void(0);" class="navItem">
                        <span class="flex items-center">
                            <iconify-icon class="nav-icon" icon="lucide:credit-card"></iconify-icon>
                            <span>{{ __('Withdraw Accounts') }}</span>
                        </span>
                        <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                    </a>
                    <ul class="sidebar-submenu">
                        @can('withdraw-account-pending')
                            <li class="">
                                <a href="{{ route('admin.withdraw.pending.accounts') }}"
                                    class="{{ isActive('admin.withdraw.pending.accounts') }}">
                                    {{ __('Pending Accounts') }}
                                </a>
                            </li>
                        @endcan
                        @can('withdraw-account-approve')
                            <li class="">
                                <a href="{{ route('admin.withdraw.approved.accounts') }}"
                                    class="{{ isActive('admin.withdraw.approved.accounts') }}">
                                    {{ __('Approved Accounts') }}
                                </a>
                            </li>
                        @endcan
                        @can('withdraw-account-rejected')
                            <li class="">
                                <a href="{{ route('admin.withdraw.rejected.accounts') }}"
                                    class="{{ isActive('admin.withdraw.rejected.accounts') }}">
                                    {{ __('Rejected Accounts') }}
                                </a>
                            </li>
                        @endcan
                    </ul>
                </li>
            @endcanany

        @endcanany

        @canany(['kyc-list', 'kyc-action', 'risk-profile-tag'])
            <li class="{{ isActive(['admin.kyc*']) }}">
                <a href="javascript:void(0);" class="navItem">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="lucide:check-square"></iconify-icon>
                        <span>{{ __('Compliance & KYC') }}</span>
                    </span>
                    <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                </a>
                <ul class="sidebar-submenu">
                    @canany(['kyc-list', 'kyc-action'])
                        <li>
                            <a href="{{ route('admin.kyc.pending') }}" class="{{ isActive('admin.kyc.pending') }}">
                                {{ __('Pending KYC') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.kyc.rejected') }}" class="{{ isActive('admin.kyc.rejected') }}">
                                {{ __('Rejected KYC') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.kyc.all') }}" class="{{ isActive('admin.kyc.all') }}">
                                {{ __('All KYC Logs') }}
                            </a>
                        </li>
                    @endcanany
                </ul>
            </li>
        @endcanany

        {{-- *************************************************************  Staff Management ********************************************************* --}}
        @canany(['staff-list', 'staff-create', 'staff-edit'])
            <li>
                <a href="{{ route('admin.staff.index') }}"
                    class="navItem {{ request()->routeIs('admin.staff*') && !request()->routeIs('admin.staff.security') ? 'active' : '' }}">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="lucide:user-cog"></iconify-icon>
                        <span>{{ __('Manage Staffs') }}</span>
                    </span>
                </a>
            </li>
        @endcanany


        {{-- *************************************************************  Plan Management ********************************************************* --}}
        @canany(['account-type-list'])
            <li
                class="{{ isActive(['admin.schedule*', 'admin.accountType*', 'admin.ibAccountType*', 'admin.settingsAccountType*']) }}">
                <a href="javascript:void(0);" class="navItem">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="lucide:album"></iconify-icon>
                        <span>{{ __('Account Type') }}</span>
                    </span>
                    <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                </a>
                <ul class="sidebar-submenu">
                    {{--                        @canany(['schema-list', 'schema-create', 'schema-edit']) --}}
                    {{--                            <li class="side-nav-item {{ isActive('admin.schedule*') }}"> --}}
                    {{--                                <a href="{{route('admin.schedule.index')}}"><i --}}
                    {{--                                        icon-name="alarm-check"></i><span>{{ __('Schedule') }}</span></a> --}}
                    {{--                            </li> --}}
                    {{--                        @endcanany --}}

                    <li>
                        <a href="{{ route('admin.accountType.index') }}" class="{{ isActive('admin.accountType*') }}">
                            {{ __('Account Type') }}
                        </a>
                    </li>

                    <li>
                        <a href="{{ route('admin.ibAccountType.index') }}"
                            class="{{ isActive('admin.ibAccountType*') }}">
                            {{ __('IB Account Type') }}
                        </a>
                    </li>


                    <li>
                        <a href="{{ route('admin.settingsAccountType') }}"
                            class="{{ isActive('admin.settingsAccountType*') }}">
                            {{ __('Account Type Settings') }}
                        </a>
                    </li>


                    {{--                        @can('schema-edit') --}}
                    {{--                        <li class="side-nav-item {{ isActive('admin.profit.deduction*') }}"> --}}
                    {{--                            <a href="{{route('admin.profit.deduction.index')}}"><i --}}
                    {{--                                    icon-name="airplay"></i><span>{{ __('Manage Profits') }}</span></a> --}}
                    {{--                        </li> --}}
                    {{--                        @endcan --}}

                </ul>
            </li>
        @endcanany
        @can('accounts-list')
            <li class="{{ isActive('admin.forex-accounts*') }}">
                <a href="javascript:void(0);" class="navItem">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="lucide:contact-2"></iconify-icon>
                        <span>{{ __('Trading Accounts') }}</span>
                    </span>
                    <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                </a>
                <ul class="sidebar-submenu">
                    <li class="{{ isActive('admin.forex-accounts', ['type' => 'real']) ? 'active' : '' }}">
                        <a href="javascript:void(0);" class="navItem">
                            <span>{{ __('Live Accounts') }}</span>
                            <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                        </a>

                        <ul class="sidebar-submenu">
                            <li>
                                <a href="{{ route('admin.forex-accounts', ['type' => 'real','status'=>'pending']) }}"
                                    class="{{ isActive('admin.forex-accounts', ['type' => 'real']) && request('status')=='pending' ? 'active' : '' }}">
                                    {{ __('Pending Accounts') }}
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.forex-accounts', ['type' => 'real','status'=>'ongoing']) }}"
                                    class="{{ isActive('admin.forex-accounts', ['type' => 'real']) && request('status')=='ongoing' ? 'active' : '' }}">
                                    {{ __('Approved Accounts') }}
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.forex-accounts', ['type' => 'real','status'=>'canceled']) }}"
                                    class="{{ isActive('admin.forex-accounts', ['type' => 'real']) && request('status')=='canceled' ? 'active' : '' }}">
                                    {{ __('Rejected Accounts') }}
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.forex-accounts', ['type' => 'real','status'=>'archive']) }}"
                                    class="{{ isActive('admin.forex-accounts', ['type' => 'real']) && request('status')=='archive' ? 'active' : '' }}">
                                    {{ __('Archive Accounts') }}
                                </a>
                            </li>
                        </ul>
                    </li>
                    
                    <li class="{{ isActive('admin.forex-accounts', ['type' => 'demo']) ? 'active' : '' }}">
                        <a href="javascript:void(0);" class="navItem">
                            <span>{{ __('Demo Accounts') }}</span>
                            <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                        </a>

                        <ul class="sidebar-submenu">
                            <li>
                                <a href="{{ route('admin.forex-accounts', ['type' => 'demo','status'=>'pending']) }}"
                                    class="{{ isActive('admin.forex-accounts', ['type' => 'demo']) && request('status')=='pending' ? 'active' : '' }}">
                                    {{ __('Pending Accounts') }}
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.forex-accounts', ['type' => 'demo','status'=>'ongoing']) }}"
                                    class="{{ isActive('admin.forex-accounts', ['type' => 'demo']) && request('status')=='ongoing' ? 'active' : '' }}">
                                    {{ __('Approved Accounts') }}
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.forex-accounts', ['type' => 'demo','status'=>'canceled']) }}"
                                    class="{{ isActive('admin.forex-accounts', ['type' => 'demo']) && request('status')=='canceled' ? 'active' : '' }}">
                                    {{ __('Rejected Accounts') }}
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.forex-accounts', ['type' => 'demo','status'=>'archive']) }}"
                                    class="{{ isActive('admin.forex-accounts', ['type' => 'demo']) && request('status')=='archive' ? 'active' : '' }}">
                                    {{ __('Archive Accounts') }}
                                </a>
                            </li>
                        </ul>
                    </li>
                    @can('forex-statement-logs')
                        <li>
                            <a href="{{ route('admin.forex.statement-logs') }}" class="{{ isActive('admin.forex.statement-logs') }}">
                                {{ __('Statement Logs') }}
                            </a>
                        </li>
                    @endcan
                </ul>        
            </li>
        @endcan

        @can('leverage-list')
            <li class="">
                <a href="javascript:void(0);" class="navItem">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="lucide:sliders"></iconify-icon>
                        <span>{{ __('Leverage') }}</span>
                    </span>
                    <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                </a>
                <ul class="sidebar-submenu">
                    <li>
                        <a href="{{ route('admin.all-leverage') }}" class="{{ isActive('admin.all-leverage') }}">
                            {{ __('All Leverage') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.pending-leverage') }}" class="{{ isActive('admin.pending-leverage') }}">
                            {{ __('Pending Leverage') }}
                        </a>
                    </li>
                </ul>
            </li>
        @endcan

        @canany(['active-positions', 'net-positions-accounts', 'net-positions-groups', 'older-positions-days'])

            <li>
                <a href="{{ route('admin.activePositions') }}"
                    class="navItem {{ isActive('admin.activePositions') }}">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="hugeicons:setting-error-03"></iconify-icon>
                        <span>{{ __('Risk Hub') }}</span>
                    </span>
                </a>
            </li>
        @endcan


        {{-- *************************************************************  Advertisement Management ********************************************************* --}}
        {{-- @canany(['advertisement-material-list', 'advertisement-material-create', 'advertisement-material-edit']) --}}

        {{--        @canany(['target-manage', 'referral-create', 'referral-list', 'referral-edit', 'referral-delete']) --}}
        {{--            <li class="{{ isActive(['admin.referral*']) }}"> --}}
        {{--                <a href="javascript:void(0);" class="navItem"> --}}
        {{--                        <span class="flex items-center"> --}}
        {{--                            <iconify-icon class="nav-icon" icon="lucide:settings-2"></iconify-icon> --}}
        {{--                            <span>{{ __('Manage Referral') }}</span> --}}
        {{--                        </span> --}}
        {{--                    <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon> --}}
        {{--                </a> --}}
        {{--                <ul class="sidebar-submenu"> --}}
        {{--                    @canany(['referral-create', 'referral-list', 'referral-edit', 'referral-delete']) --}}
        {{--                        <li> --}}
        {{--                            <a href="{{ route('admin.referral.level.index') }}" --}}
        {{--                               class="{{ isActive('admin.referral.level*') }}"> --}}
        {{--                                {{ __('Multi Level Referral') }} --}}
        {{--                            </a> --}}
        {{--                        </li> --}}
        {{--                        <li> --}}
        {{--                            <a href="{{ route('admin.referral.index') }}" --}}
        {{--                               class="{{ isActive('admin.referral.index') }}"> --}}
        {{--                                {{ __('Targets Referral') }} --}}
        {{--                            </a> --}}
        {{--                        </li> --}}
        {{--                    @endcanany --}}

        {{--                </ul> --}}
        {{--            </li> --}}
        {{--        @endcanany --}}

        {{-- @endcanany --}}
        @canany(['ib-list', 'ib-action', 'ib-form-manage'])
            <li class="{{ isActive(['admin.ib*']) }}">
                <a href="javascript:void(0);" class="navItem">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="lucide:users"></iconify-icon>
                        <span>{{ __('Manage IB') }}</span>
                    </span>
                    <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                </a>
                <ul class="sidebar-submenu">
                    @canany(['ib-list', 'ib-action'])
                        <li>
                            <a href="{{ route('admin.ib.pending.list') }}"
                                class="{{ isActive('admin.ib.pending.list') }}">
                                {{ __('Pending IB') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.ib.approved.list') }}"
                                class="{{ isActive('admin.ib.approved.list') }}">
                                {{ __('Approved IB') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.ib.rejected.list') }}"
                                class="{{ isActive('admin.ib.rejected.list') }}">
                                {{ __('Rejected IB') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.ib.all.list') }}" class="{{ isActive('admin.ib.all.list') }}">
                                {{ __('All IB Logs') }}
                            </a>
                        </li>
                    @endcanany
                    @can('ib-form-manage')
                        <li>
                            <a href="{{ route('admin.ib-form.index') }}" class="{{ isActive('admin.ib-form*') }}">
                                {{ __('IB Form') }}
                            </a>
                        </li>
                    @endcan
                    @can('advertisement-material-edit')
                        <li>
                            <a href="{{ route('admin.advertisement_material.index') }}"
                                class="{{ isActive('admin.advertisement_material*') }}">
                                {{ __('IB Resources') }}
                            </a>
                        </li>
                    @endcan
                </ul>
            </li>
        @endcanany

        {{-- *************************************************************  Custom Payment Account Management ********************************************************* --}}
        @canany(['payment-deposit-list', 'payment-deposit-action', 'payment-deposit-form-manage'])
            <li class="side-nav-item side-nav-dropdown {{ isActive(['admin.payment-deposit*']) }}">
                <a href="javascript:void(0);" class="navItem">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="lucide:credit-card"></iconify-icon>
                        <span>{{ __('Custom Accounts') }}</span>
                    </span>
                    <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                </a>
                <ul class="sidebar-submenu">
                    @canany(['payment-deposit-list', 'payment-deposit-action'])
                        <li>
                            <a href="{{ route('admin.payment-deposit.pending.list') }}"
                                class="{{ isActive('admin.payment-deposit.pending.list') }}">
                                {{ __('Pending Requests') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.payment-deposit.approved.list') }}"
                                class="{{ isActive('admin.payment-deposit.approved.list') }}">
                                {{ __('Approved Requests') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.payment-deposit.rejected.list') }}"
                                class="{{ isActive('admin.payment-deposit.rejected.list') }}">
                                {{ __('Rejected Requests') }}
                            </a>
                        </li>
                    @endcanany
                    @can('payment-deposit-form-manage')
                        <li>
                            <a href="{{ route('admin.payment-deposit-form.index') }}"
                                class="{{ isActive('admin.payment-deposit-form*') }}">
                                {{ __('Manage Forms') }}
                            </a>
                        </li>
                    @endcan
                </ul>
            </li>
        @endcanany

        {{-- *************************************************************  Transactions ********************************************************* --}}

        @canany(['transaction-list', 'customer-transactions-stats', 'customer-network-stats', 'ib-leaderboard-list'])
            <li
                class="side-nav-item side-nav-dropdown {{ isActive(['admin.transactions.report', 'admin.referral-network.report']) }}">
                <a href="javascript:void(0);" class="navItem">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="mdi:file-report-outline"></iconify-icon>
                        <span>{{ __('Reports') }}</span>
                    </span>
                    <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                </a>
                <ul class="sidebar-submenu">
                    @can('transaction-list')
                        <li class="">
                            <a href="{{ route('admin.transactions') }}" class="{{ isActive('admin.transactions') }}">
                                {{ __('Transactions') }}
                            </a>
                        </li>
                    @endcan
                    @can('customer-transactions-stats')
                        <li>
                            <a href="{{ route('admin.transactions.report') }}"
                                class="{{ isActive('admin.transactions.report') }}">
                                {{ __('Payment Overview') }}
                            </a>
                        </li>
                    @endcan
                    @can('customer-network-stats')
                        <li>
                            <a href="{{ route('admin.referral-network.report') }}"
                                class="{{ isActive('admin.referral-network.report') }}">
                                {{ __('Referral Network Stats') }}
                            </a>
                        </li>
                    @endcan
                    @can('ib-leaderboard-list')
                        <li class="">
                            <a href="{{ route('admin.leaderboard.index') }}"
                                class="{{ isActive('admin.leaderboard.index') }}">
                                {{ __('IB Leaderboard') }}
                            </a>
                        </li>
                    @endcan
                </ul>
            </li>
        @endcanany

        {{-- ************************************************************* Others ********************************************************* --}}
        @canany(['subscriber-list', 'subscriber-mail-send'])
            <li class="">
                <a href="{{ route('admin.subscriber') }}" class="navItem {{ isActive('admin.subscriber') }}">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="lucide:mail-open"></iconify-icon>
                        <span>{{ __('All Subscriber') }}</span>
                    </span>
                </a>
            </li>
        @endcanany
        @canany(['support-ticket-list'])
            <li class="">
                <a href="{{ route('admin.ticket.index') }}"
                    class="navItem {{ isActive('admin.ticket.index') }} || {{ isActive('admin.ticket.show*') }}">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="ix:support"></iconify-icon>
                        <span>{{ __('Tickets') }}</span>
                    </span>
                </a>
            </li>
        @endcanany


        {{-- @can('custom-css')
            <li>
                <a href="{{ route('admin.custom-css') }}" class="navItem {{ isActive('admin.custom-css') }}">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="lucide:braces"></iconify-icon>
                        <span>{{ __('Custom CSS') }}</span>
                    </span>
                </a>
            </li>
        @endcan --}}
        @auth('admin')
            <li class="">
                <a href="javascript:void(0);" class="navItem">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="mdi:partnership"></iconify-icon>
                        <span>{{ __('Partnership') }}</span>
                    </span>
                    <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                </a>
                <ul class="sidebar-submenu">
                    @can('levels-list')
                        <li>
                            <a href="{{ route('admin.manageLevel') }}" class="{{ isActive('admin.manageLevel') }}">
                                {{ __('Manage Levels') }}
                            </a>
                        </li>
                    @endcan
                    @can('multi-ib-level-list')
                        <li>
                            <a href="{{ route('admin.multi-ib-level.index') }}"
                                class="{{ isActive('admin.multi-ib-level*') }}">
                                {{ __('Multi IB Levels') }}
                            </a>
                        </li>
                    @endcan
                    <li class="">
                        <a href="{{ route('admin.symbols.index') }}" class="{{ isActive('admin.symbols*') }}">
                            {{ __('Symbols') }}
                        </a>
                    </li>
                    @can('symbols-list')
                        <li class="">
                            <a href="{{ route('admin.symbol-groups.index') }}"
                                class="{{ isActive('admin.symbol-groups*') }}">
                                {{ __('Symbol Groups') }}
                            </a>
                        </li>
                    @endcan
                    @can('rebate-rules-list')
                        <li class="">
                            <a href="{{ route('admin.rebate-rules.index') }}"
                                class="{{ isActive('admin.rebate-rules*') }}">
                                {{ __('Rebate Rules') }}
                            </a>
                        </li>
                    @endcan
                    @can('ib-group-list')
                        <li class="">
                            <a href="{{ route('admin.ib-group.index') }}" class="{{ isActive('admin.ib-group*') }}">
                                {{ __('IB Groups') }}
                            </a>
                        </li>
                    @endcan
                </ul>
            </li>
        @endauth

        @canany(['symbols-list', 'rebute-rules-list', 'levels-list'])
            <li class="">
                <a href="javascript:void(0);" class="navItem">
                    <span class="flex items-center">
                        <iconify-icon class="nav-icon" icon="lucide:square-activity"></iconify-icon>
                        <span>{{ __('Activity Logs') }}</span>
                    </span>
                    <iconify-icon class="icon-arrow" icon="heroicons-outline:chevron-right"></iconify-icon>
                </a>
                <ul class="sidebar-submenu">
                    <li>
                        <a href="{{ route('admin.activity-logs.index') }}" class="{{ isActive('admin.activity-logs.index') }}">
                            {{ __('All Activities') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.activity-logs.users') }}" class="{{ isActive('admin.activity-logs.users') }}">
                            {{ __('User Activities') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.activity-logs.staff') }}" class="{{ isActive('admin.activity-logs.staff') }}">
                            {{ __('Staff Activities') }}
                        </a>
                    </li>
                </ul>
            </li>
        @endcanany
    </ul>
</div>
<div class="stickySetting_menu sticky border-t dark:border-slate-800 z-50 bottom-0 px-6 py-3">
    {{-- ************************************************************* Site  Settings ********************************************************* --}}
    @canany(['site-setting'])
        @canany(['site-setting'])
            <a href="{{ route('admin.settings.index') }}" class="navItem {{ isActive(['admin.settings*']) }}">
                <span class="flex items-center">
                    <iconify-icon class="nav-icon" icon="lucide:settings"></iconify-icon>
                    <span>{{ __('Settings') }}</span>
                </span>
            </a>
        @endcanany
    @endcanany
</div>
