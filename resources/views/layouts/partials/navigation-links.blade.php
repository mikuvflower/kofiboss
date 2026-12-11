<nav class="flex-1 overflow-y-auto p-3 text-sm" aria-label="Main menu">
    @if(auth()->user()->role === 'owner')
        <a href="{{ route('dashboard') }}" aria-current="{{ request()->routeIs('dashboard') ? 'page' : 'false' }}" class="kofi-nav-item" :class="desktopNavCollapsed ? 'xl:justify-center xl:gap-0 xl:px-2' : ''" aria-label="Dashboard" title="Dashboard"><span aria-hidden="true">▦</span><span :class="desktopNavCollapsed ? 'xl:hidden' : ''">Dashboard</span></a>
    @endif
    <a href="{{ route('pos') }}" aria-current="{{ request()->routeIs('pos') ? 'page' : 'false' }}" class="kofi-nav-item" :class="desktopNavCollapsed ? 'xl:justify-center xl:gap-0 xl:px-2' : ''" aria-label="Sales" title="Sales"><span aria-hidden="true">▣</span><span :class="desktopNavCollapsed ? 'xl:hidden' : ''">Sales</span></a>
    <a href="{{ route('receipts.index') }}" aria-current="{{ request()->routeIs('receipts.*') ? 'page' : 'false' }}" class="kofi-nav-item" :class="desktopNavCollapsed ? 'xl:justify-center xl:gap-0 xl:px-2' : ''" aria-label="Receipts" title="Receipts"><span aria-hidden="true">▤</span><span :class="desktopNavCollapsed ? 'xl:hidden' : ''">Receipts</span></a>
    <a href="{{ route('shifts.index') }}" aria-current="{{ request()->routeIs('shifts.*') ? 'page' : 'false' }}" class="kofi-nav-item" :class="desktopNavCollapsed ? 'xl:justify-center xl:gap-0 xl:px-2' : ''" aria-label="Shift" title="Shift"><span aria-hidden="true">◷</span><span :class="desktopNavCollapsed ? 'xl:hidden' : ''">Shift</span></a>
    @if(auth()->user()->role === 'owner')
        <a href="{{ route('owner.products.index') }}" aria-current="{{ request()->routeIs('owner.products.*') ? 'page' : 'false' }}" class="kofi-nav-item" :class="desktopNavCollapsed ? 'xl:justify-center xl:gap-0 xl:px-2' : ''" aria-label="Items" title="Items"><span aria-hidden="true">☷</span><span :class="desktopNavCollapsed ? 'xl:hidden' : ''">Items</span></a>
    @endif
    <a href="{{ route('password.edit') }}" aria-current="{{ request()->routeIs('password.*') ? 'page' : 'false' }}" class="kofi-nav-item" :class="desktopNavCollapsed ? 'xl:justify-center xl:gap-0 xl:px-2' : ''" aria-label="Settings" title="Settings"><span aria-hidden="true">⚙</span><span :class="desktopNavCollapsed ? 'xl:hidden' : ''">Settings</span></a>
    @if(auth()->user()->role === 'owner')
        <div class="mt-3 border-t border-kofi-line pt-3">
            <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wide text-kofi-muted" :class="desktopNavCollapsed ? 'xl:hidden' : ''">Back office</p>
            <div class="ml-6 space-y-1 border-l border-kofi-line pl-3 text-xs" :class="desktopNavCollapsed ? 'xl:ml-0 xl:border-0 xl:pl-0' : ''">
                <a href="{{ route('owner.reports.index') }}" aria-current="{{ request()->routeIs('owner.reports.*') ? 'page' : 'false' }}" class="flex min-h-10 items-center gap-2 rounded px-2 py-2 text-kofi-muted hover:text-kofi-green-dark" :class="desktopNavCollapsed ? 'xl:justify-center xl:gap-0 xl:px-1' : ''" aria-label="Sales report" title="Sales report"><span aria-hidden="true">▥</span><span :class="desktopNavCollapsed ? 'xl:hidden' : ''">Sales report</span></a>
                <a href="{{ route('owner.ingredients.index') }}" class="flex min-h-10 items-center gap-2 rounded px-2 py-2 text-kofi-muted hover:text-kofi-green-dark" :class="desktopNavCollapsed ? 'xl:justify-center xl:gap-0 xl:px-1' : ''" aria-label="Inventory" title="Inventory"><span aria-hidden="true">▤</span><span :class="desktopNavCollapsed ? 'xl:hidden' : ''">Inventory</span></a>
                <a href="{{ route('owner.staff.index') }}" class="flex min-h-10 items-center gap-2 rounded px-2 py-2 text-kofi-muted hover:text-kofi-green-dark" :class="desktopNavCollapsed ? 'xl:justify-center xl:gap-0 xl:px-1' : ''" aria-label="Staff accounts" title="Staff accounts"><span aria-hidden="true">♟</span><span :class="desktopNavCollapsed ? 'xl:hidden' : ''">Staff accounts</span></a>
                <a href="{{ route('owner.voids.index') }}" class="flex min-h-10 items-center gap-2 rounded px-2 py-2 text-kofi-muted hover:text-kofi-green-dark" :class="desktopNavCollapsed ? 'xl:justify-center xl:gap-0 xl:px-1' : ''" aria-label="Void requests" title="Void requests"><span aria-hidden="true">↶</span><span :class="desktopNavCollapsed ? 'xl:hidden' : ''">Void requests</span></a>
            </div>
        </div>
    @elseif(auth()->user()->is_manager)
        <a href="{{ route('owner.voids.index') }}" class="kofi-nav-item" :class="desktopNavCollapsed ? 'xl:justify-center xl:gap-0 xl:px-2' : ''" aria-label="Void management" title="Void management"><span aria-hidden="true">↶</span><span :class="desktopNavCollapsed ? 'xl:hidden' : ''">Void management</span></a>
        <a href="{{ route('voids.index') }}" class="kofi-nav-item" :class="desktopNavCollapsed ? 'xl:justify-center xl:gap-0 xl:px-2' : ''" aria-label="My void requests" title="My void requests"><span aria-hidden="true">▤</span><span :class="desktopNavCollapsed ? 'xl:hidden' : ''">My void requests</span></a>
    @else
        <a href="{{ route('voids.index') }}" class="kofi-nav-item" :class="desktopNavCollapsed ? 'xl:justify-center xl:gap-0 xl:px-2' : ''" aria-label="Void requests" title="Void requests"><span aria-hidden="true">↶</span><span :class="desktopNavCollapsed ? 'xl:hidden' : ''">Void requests</span></a>
    @endif
    <a href="{{ route('support') }}" aria-current="{{ request()->routeIs('support') ? 'page' : 'false' }}" class="kofi-nav-item" :class="desktopNavCollapsed ? 'xl:justify-center xl:gap-0 xl:px-2' : ''" aria-label="Support" title="Support"><span aria-hidden="true">ⓘ</span><span :class="desktopNavCollapsed ? 'xl:hidden' : ''">Support</span></a>
</nav>
