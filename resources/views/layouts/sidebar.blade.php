@php
    $role = strtolower(auth()->user()->role->name ?? '');
    $roleId = (int)(auth()->user()->role_id ?? 0);
    // pr($roleId); die;
    $isSaleUser   = $roleId === 2;
    $isPurchaseUser   = $roleId === 3;
    $isGateUser   = $roleId === 4;
    $isWeightUser = $roleId === 5;
    $isUnloadUser = $roleId === 6;
    $isLabUser    = $roleId === 8;
    $isDispatchUser = $roleId === 7;
    $isProdUser   = $roleId === 9;
    $isAccountent   = $roleId === 11;

    $productsActive = request()->routeIs('brands*','products*','sizes*','grades*','units*', 'grades.composition*', 'grade_properties*', 'grade_min_max*');
    $locationsActive = request()->routeIs('cities*','states*');
    $usersActive = request()->routeIs('users.*');
    $ordersActive = request()->routeIs('saleOrders*', 'purchase*');
@endphp
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<aside class="sidebar-vertical" id="sidebarVertical">
    <div class="sidebar-brand-box">
        <a href="{{ $isGateUser ? route('dashboard.gate') : route('dashboard.gate') }}" class="sidebar-brand-link" title="TTC Robotronics">
            <div class="sidebar-logo-card"><img src="{{ asset('assets/images/ttc-logo.png') }}" alt="TTC Robotronics" class="sidebar-brand-img"></div>
        </a>
        <button type="button" class="sidebar-close-btn d-lg-none" id="sidebarCloseBtn" onclick="closeSidebarMobile(event)" aria-label="Close Sidebar"><i class="fa-solid fa-xmark"></i></button>
    </div>

    <div class="sidebar-nav-container">
        <ul class="sidebar-menu-list">
            @if($isGateUser)
                <li class="sidebar-item">
                    <a href="{{ route('dashboard.gate') }}" class="sidebar-link {{ request()->routeIs('dashboard.gate') ? 'active' : '' }}">
                        <i class="fa-solid fa-gauge-high nav-icon"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a href="{{ route('gate.index') }}" class="sidebar-link {{ request()->routeIs('gate.index') ? 'active' : '' }}">
                        <i class="fa-solid fa-right-to-bracket nav-icon"></i>
                        <span>Vehicle Management</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a href="{{ route('gate.history') }}" class="sidebar-link {{ request()->routeIs('gate.history') ? 'active' : '' }}">
                        <i class="fa-solid fa-clock-rotate-left nav-icon"></i>
                        <span>History</span>
                    </a>
                </li>
            @endif

            @if($isWeightUser)

                <li class="sidebar-item">
                    <a href="{{ route('dashboard.weight') }}" class="sidebar-link {{ request()->routeIs('dashboard.weight') ? 'active' : '' }}">
                        <i class="fa-solid fa-gauge-high nav-icon"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a href="{{ route('weight.index') }}" class="sidebar-link {{ request()->routeIs('weight.index') ? 'active' : '' }}">
                        <i class="fa-solid fa-weight-scale nav-icon"></i>
                        <span>Weight Management</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a href="#reportsCollapse" class="sidebar-link" data-bs-toggle="collapse" data-bs-target="#reportsCollapse" role="button" aria-expanded="false" aria-controls="reportsCollapse"><i class="fa-solid fa-chart-column nav-icon"></i><span>Reports</span><i class="fa-solid fa-chevron-down submenu-arrow"></i></a>
                    <div class="collapse" id="reportsCollapse">
                        <ul class="sidebar-submenu-list">
                            <li class="submenu-item"><a href="{{ route('weight.history') }}" class="submenu-link {{ request()->routeIs('weight.history') ? 'active' : '' }}"><span class="submenu-dot"></span><span>History</span></a></li>
                        </ul>
                    </div>
                </li>
            @endif

            @if($isUnloadUser)
                <li class="sidebar-item">
                    <a href="{{ route('dashboard.unloader') }}" class="sidebar-link {{ request()->routeIs('dashboard.unloader') ? 'active' : '' }}">
                        <i class="fa-solid fa-gauge-high nav-icon"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                @php
                    $active = str_contains(request()->path(), 'unload-materials');
                    $active = str_contains(request()->path(), 'unloadmaterials');
                @endphp
                <li class="sidebar-item">
                    <a href="{{ route('unloader.index') }}" class="sidebar-link {{ $active ? 'active' : '' }}">
                        <i class="fa-solid fa-truck-pickup nav-icon"></i>
                        <span>Unload Materials</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="{{ route('unloader.vehicleHistory') }}" class="sidebar-link {{ (request()->route()->getAction()['as'] == 'unloader.vehicleHistory') || $active ? 'active' : '' }}">
                        <i class="fa-solid fa-truck-pickup nav-icon"></i>
                        <span>Unload Materials History</span>
                    </a>
                </li>
            @endif

            @if($isLabUser)
                <li class="sidebar-item">
                    <a href="{{ route('dashboard.lab') }}" class="sidebar-link {{ request()->routeIs('dashboard.lab') ? 'active' : '' }}">
                        <i class="fa-solid fa-gauge-high nav-icon"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a href="{{ route('lab.index') }}" class="sidebar-link {{ request()->routeIs('lab.index') ? 'active' : '' }}">
                        <i class="fa-solid fa-right-to-bracket nav-icon"></i>
                        <span>Lab Management</span>
                    </a>
                </li>
            @endif

            @if($isDispatchUser)
                <li class="sidebar-item">
                    <a href="{{ route('dashboard.dispatch') }}" class="sidebar-link {{ request()->routeIs('dashboard.dispatch') ? 'active' : '' }}">
                        <i class="fa-solid fa-gauge-high nav-icon"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="{{ route('dispatch.index') }}" class="sidebar-link {{ request()->routeIs('dispatch.index') ? 'active' : '' }}">
                        <i class="fa-solid fa-right-to-bracket nav-icon"></i>
                        <span>Dispatch Management</span>
                    </a>
                </li>
            @endif
            @if($isSaleUser)
                <li class="sidebar-item">
                    <a href="{{ route('dashboard.sale') }}" class="sidebar-link {{ request()->routeIs('dashboard.sale') ? 'active' : '' }}">
                        <i class="fa-solid fa-gauge-high nav-icon"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="{{ route('saleOrders') }}" class="sidebar-link {{ request()->routeIs('saleOrders*') ? 'active' : '' }}">
                        <i class="fa-solid fa-cart-shopping nav-icon"></i>
                        <span>Sale Orders</span>
                    </a>
                </li>
            @endif
            @if($isPurchaseUser)
                <li class="sidebar-item">
                    <a href="{{ route('dashboard.purchase') }}" class="sidebar-link {{ request()->routeIs('dashboard.purchase') ? 'active' : '' }}">
                        <i class="fa-solid fa-gauge-high nav-icon"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="{{ route('purchase') }}" class="sidebar-link {{ request()->routeIs('purchase*') ? 'active' : '' }}">
                        <i class="fa-solid fa-cart-shopping nav-icon"></i>
                        <span>Purchase Orders</span>
                    </a>
                </li>
            @endif
            @if(in_array($role,['admin']))
                <li class="sidebar-item"><a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"><i class="fa-solid fa-chart-pie nav-icon"></i><span>Dashboard</span><span class="sidebar-badge text-white" style="background-color:var(--primary-red);">Live</span></a></li>

                <li class="sidebar-item">
                    <a href="#ordersCollapse" class="sidebar-link {{ $ordersActive ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#ordersCollapse" role="button" aria-expanded="{{ $ordersActive ? 'true' : 'false' }}" aria-controls="ordersCollapse"><i class="fa-solid fa-cart-shopping nav-icon"></i><span>Manage Orders</span><i class="fa-solid fa-chevron-down submenu-arrow"></i></a>
                    <div class="collapse {{ $ordersActive ? 'show' : '' }}" id="ordersCollapse">
                        <ul class="sidebar-submenu-list">
                            <li class="submenu-item"><a href="{{ route('saleOrders') }}" class="submenu-link {{ request()->routeIs('saleOrders*') ? 'active' : '' }}"><span class="submenu-dot"></span><span>Sale Orders</span></a></li>
                            <li class="submenu-item"><a href="{{ route('purchase') }}" class="submenu-link {{ request()->routeIs('purchase*') ? 'active' : '' }}"><span class="submenu-dot"></span><span>Purchase Orders</span></a></li>
                        </ul>
                    </div>
                </li>

                <li class="sidebar-item">
                    <a href="{{ route('customers') }}" class="sidebar-link {{ request()->routeIs('customers*') ? 'active' : '' }}">
                        <i class="fa-solid fa-users nav-icon"></i>
                        <span>Customers</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="{{ route('rawMaterials') }}" class="sidebar-link {{ request()->routeIs('rawMaterials*') ? 'active' : '' }}">
                        <i class="fa-solid fa-boxes-stacked nav-icon"></i>
                        <span>RM Stock</span>
                    </a>
                </li>
                {{-- <li class="sidebar-item">
                    <a href="{{ route('finishedMaterials') }}" class="sidebar-link {{ request()->routeIs('finishedMaterials*') ? 'active' : '' }}">
                        <i class="fa-solid fa-boxes-stacked nav-icon"></i>
                        <span>Finished Materials</span>
                    </a>
                </li> --}}
                <li class="sidebar-item">
                    <a href="{{ route('dispatchMaterials') }}" class="sidebar-link {{ request()->routeIs('dispatchMaterials*') ? 'active' : '' }}">
                        <i class="fa-solid fa-boxes-stacked nav-icon"></i>
                        <span>Dispatch Report</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="{{ route('scrapDispatch.history') }}" class="sidebar-link {{ request()->routeIs('scrapDispatch.history') ? 'active' : '' }}">
                        <i class="fa-solid fa-clock-rotate-left nav-icon"></i>
                        <span>Scrap Dispatch History</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="{{ route('finishedMaterial') }}" class="sidebar-link {{ request()->routeIs('finishedMaterial*') ? 'active' : '' }}">
                        <i class="fa-solid fa-boxes-stacked nav-icon"></i>
                        <span>FM Stock</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="{{ route('sizeWiseindex') }}" class="sidebar-link {{ request()->routeIs('sizeWiseindex*') ? 'active' : '' }}">
                        <i class="fa-solid fa-boxes-stacked nav-icon"></i>
                        <span>Size Report</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a href="{{ route('vehicleHistories') }}" class="sidebar-link {{ request()->routeIs('vehicleHistories*') ? 'active' : '' }}">
                        <i class="fa-solid fa-truck nav-icon"></i>
                        <span>Vehicle History</span>
                    </a>
                </li>

                 <li class="sidebar-item">
                    <a href="{{ route('pendingOrders') }}" class="sidebar-link {{ request()->routeIs('pendingOrders*') ? 'active' : '' }}">
                        <i class="fa-solid fa-truck nav-icon"></i>
                        <span>Client Wise Pending Orders</span>
                    </a>
                </li>


                <li class="sidebar-item">
                    <a href="#ordersCollapse" class="sidebar-link {{ $ordersActive ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#ordersCollapse" role="button" aria-expanded="{{ $ordersActive ? 'true' : 'false' }}" aria-controls="ordersCollapse"><i class="fa-solid fa-cart-shopping nav-icon"></i><span>Vouchers</span><i class="fa-solid fa-chevron-down submenu-arrow"></i></a>
                    <div class="collapse {{ $ordersActive ? 'show' : '' }}" id="ordersCollapse">
                        <ul class="sidebar-submenu-list">
                            <li class="submenu-item"><a href="{{ route('vouchers_list') }}" class="submenu-link {{ request()->routeIs('vouchers_list*') ? 'active' : '' }}"><span class="submenu-dot"></span><span>Vouchers List</span></a></li>
                            <li class="submenu-item"><a href="{{ route('vouchers_ledger') }}" class="submenu-link {{ request()->routeIs('vouchers_ledger*') ? 'active' : '' }}"><span class="submenu-dot"></span><span>Vouchers Ledger</span></a></li>
                        </ul>
                    </div>
                </li>

                <li class="sidebar-item">
                    <a href="{{ route('saleOrders.compliance-report-listing') }}" class="sidebar-link {{ request()->routeIs('saleOrders.compliance-report-listing') ? 'active' : '' }}">
                        <i class="fa-solid fa-boxes-stacked nav-icon"></i>
                        <span>Compliance Report</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="#productsCollapse" class="sidebar-link {{ $productsActive ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#productsCollapse" role="button" aria-expanded="{{ $productsActive ? 'true' : 'false' }}" aria-controls="productsCollapse"><i class="fa-solid fa-boxes nav-icon"></i><span>Manage Products</span><i class="fa-solid fa-chevron-down submenu-arrow"></i></a>
                    <div class="collapse {{ $productsActive ? 'show' : '' }}" id="productsCollapse">
                        <ul class="sidebar-submenu-list">
                            <li class="submenu-item">
                                <a href="{{ route('brands') }}" class="submenu-link {{ request()->routeIs('brands*') ? 'active' : '' }}">
                                    <span class="submenu-dot"></span>
                                    <span>Brands</span>
                                </a>
                            </li>
                            <li class="submenu-item">
                                <a href="{{ route('products') }}" class="submenu-link {{ request()->routeIs('products*') ? 'active' : '' }}">
                                    <span class="submenu-dot"></span>
                                    <span>Products</span>
                                </a>
                            </li>
                            <li class="submenu-item">
                                <a href="{{ route('sizes') }}" class="submenu-link {{ request()->routeIs('sizes*') ? 'active' : '' }}">
                                    <span class="submenu-dot"></span>
                                    <span>Sizes</span>
                                </a>
                            </li>
                            <li class="submenu-item">
                                <a href="{{ route('grades') }}" class="submenu-link {{ request()->routeIs('grades*') ? 'active' : '' }}">
                                    <span class="submenu-dot"></span>
                                    <span>Grades</span>
                                </a>
                            </li>
                            {{-- <li class="submenu-item">
                                <a href="{{ route('grades.composition') }}" class="submenu-link {{ request()->routeIs('grades.composition*') ? 'active' : '' }}">
                                    <span class="submenu-dot"></span>
                                    <span>Grade Compositions</span>
                                </a>
                            </li>
                            <li class="submenu-item">
                                <a href="{{ route('grade_properties') }}" class="submenu-link {{ request()->routeIs('grade_properties*') ? 'active' : '' }}">
                                    <span class="submenu-dot"></span>
                                    <span>Grade Properties</span>
                                </a>
                            </li>
                            <li class="submenu-item">
                                <a href="{{ route('grade_min_max') }}" class="submenu-link {{ request()->routeIs('grade_min_max*') ? 'active' : '' }}">
                                    <span class="submenu-dot"></span>
                                    <span>Grade Min/Max Values</span>
                                </a>
                            </li> --}}
                            <li class="submenu-item">
                                <a href="{{ route('units') }}" class="submenu-link {{ request()->routeIs('units*') ? 'active' : '' }}">
                                    <span class="submenu-dot"></span>
                                    <span>Units</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                <li class="sidebar-item">
                    <a href="#locationsCollapse" class="sidebar-link {{ $locationsActive ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#locationsCollapse" role="button" aria-expanded="{{ $locationsActive ? 'true' : 'false' }}" aria-controls="locationsCollapse"><i class="fa-solid fa-location-dot nav-icon"></i><span>Manage Locations</span><i class="fa-solid fa-chevron-down submenu-arrow"></i></a>
                    <div class="collapse {{ $locationsActive ? 'show' : '' }}" id="locationsCollapse">
                        <ul class="sidebar-submenu-list">
                            <li class="submenu-item">
                                <a href="{{ route('cities') }}" class="submenu-link {{ request()->routeIs('cities*') ? 'active' : '' }}">
                                    <span class="submenu-dot"></span>
                                    <span>Cities</span>
                                </a>
                            </li>
                            <li class="submenu-item">
                                <a href="{{ route('states') }}" class="submenu-link {{ request()->routeIs('states*') ? 'active' : '' }}">
                                    <span class="submenu-dot"></span>
                                    <span>States</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                <li class="sidebar-item">
                    <a href="#usersCollapse" class="sidebar-link {{ $usersActive ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#usersCollapse" role="button" aria-expanded="{{ $usersActive ? 'true' : 'false' }}" aria-controls="usersCollapse"><i class="fa-solid fa-users nav-icon"></i><span>Manage Users</span><i class="fa-solid fa-chevron-down submenu-arrow"></i></a>
                    <div class="collapse {{ $usersActive ? 'show' : '' }}" id="usersCollapse">
                        <ul class="sidebar-submenu-list">
                            <li class="submenu-item"><a href="{{ route('users.users') }}" class="submenu-link {{ request()->routeIs('users.users') ? 'active' : '' }}"><span class="submenu-dot"></span><span>All Users</span></a></li>
                            @if($role === 'admin')
                                <li class="submenu-item"><a href="{{ route('users.add') }}" class="submenu-link {{ request()->routeIs('users.add') ? 'active' : '' }}"><span class="submenu-dot"></span><span>Add User / Role</span></a></li>
                            @endif
                            <li class="submenu-item"><a href="{{ route('users.branches') }}" class="submenu-link {{ request()->routeIs('users.branches') ? 'active' : '' }}"><span class="submenu-dot"></span><span>Branch Details</span></a></li>
                        </ul>
                    </div>
                </li>
            @endif

            @if($isProdUser)
            @php
                $productsActive = request()->routeIs('productions*', 'production-history');
            @endphp
            <li class="sidebar-item">
                <li class="sidebar-item">
                    <a href="{{ route('dashboard.production') }}" class="sidebar-link {{ request()->routeIs('dashboard.production') ? 'active' : '' }}">
                        <i class="fa-solid fa-gauge-high nav-icon"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <a href="#productsCollapse" class="sidebar-link {{ $productsActive ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#productsCollapse" role="button" aria-expanded="{{ $productsActive ? 'true' : 'false' }}" aria-controls="productsCollapse">
                    <i class="fa-solid fa-boxes nav-icon"></i>
                    <span>Work Order</span>
                    <i class="fa-solid fa-chevron-down submenu-arrow"></i>
                </a>
                <div class="collapse {{ $productsActive ? 'show' : '' }}" id="productsCollapse">
                    <ul class="sidebar-submenu-list">
                        <li class="submenu-item">
                            <a href="{{ route('productions') }}" class="submenu-link {{ request()->routeIs('productions') ? 'active' : '' }}">
                                <span class="submenu-dot"></span>
                                <span>Pending Work Order's</span>
                            </a>
                        </li>
                        {{-- <li class="submenu-item">
                            <a href="{{ route('productions.unlinked-listings') }}" class="submenu-link {{ request()->routeIs('productions.unlinked-listings') ? 'active' : '' }}">
                                <span class="submenu-dot"></span>
                                <span>Self Production</span>
                            </a>
                        </li> --}}
                        <li class="submenu-item">
                            <a href="{{ route('production-history') }}" class="submenu-link {{ request()->routeIs('production-history') ? 'active' : '' }}">
                                <span class="submenu-dot"></span>
                                <span>Production History</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            @endif

            @if($isAccountent)
                <li class="sidebar-item">
                    <a href="{{ route('dashboard.account') }}" class="sidebar-link {{ request()->routeIs('dashboard.account') ? 'active' : '' }}">
                        <i class="fa-solid fa-gauge-high nav-icon"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a href="{{ route('accounts') }}" class="sidebar-link {{ request()->routeIs('accounts') ? 'active' : '' }}">
                        <i class="fa-solid fa-right-to-bracket nav-icon"></i>
                        <span>Accounts</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a href="{{ route('scrapDispatch.index') }}" class="sidebar-link {{ request()->routeIs('scrapDispatch.index') ? 'active' : '' }}">
                        <i class="fa-solid fa-recycle nav-icon"></i>
                        <span>Scrap Dispatch</span>
                    </a>
                </li>

                <li class="sidebar-item">
                    <a href="{{ route('scrapDispatch.history') }}" class="sidebar-link {{ request()->routeIs('scrapDispatch.history') ? 'active' : '' }}">
                        <i class="fa-solid fa-clock-rotate-left nav-icon"></i>
                        <span>Scrap Dispatch History</span>
                    </a>
                </li>
            @endif
        </ul>
    </div>

    <div class="sidebar-footer-widget">
        <div class="sidebar-user-avatar">{{ strtoupper(substr(auth()->user()->first_name ?? ($user->first_name ?? 'A'),0,1)) }}</div>
        <div class="user-info-text text-truncate">
            <div class="user-name text-truncate text-white fw-bold" style="font-size:0.85rem;">{{ auth()->user()->name ?? ($user->name ?? 'User') }}</div>
            <div class="user-role" style="font-size:0.7rem;color:#94A3B8;">{{ auth()->user()->role->name ?? ($user->role->name ?? 'Admin') }}</div>
        </div>
    </div>
</aside>
