<nav class="dashboard-navigation" aria-label="Navigasi utama">
    <details class="dashboard-sidebar">
        <summary class="dashboard-menu-toggle" aria-label="Buka menu">
            <span class="hamburger-lines" aria-hidden="true"><span></span><span></span><span></span></span>
            <span class="visually-hidden">Menu</span>
        </summary>
        <button class="dashboard-sidebar-backdrop" type="button" aria-label="Tutup menu" onclick="this.closest('details').open = false"></button>
        <div class="dashboard-sidebar-panel">
            <div class="dashboard-sidebar-heading">
                <span class="dashboard-sidebar-title">Pilih halaman</span>
                <button class="dashboard-sidebar-close" type="button" onclick="this.closest('details').open = false">Tutup</button>
            </div>
            <div class="dashboard-sidebar-links">
                @foreach ($sidebarItems as $item)
                    <a class="dashboard-link {{ request()->routeIs($item['active']) ? 'active' : '' }}"
                        href="{{ route($item['route']) }}"
                        onclick="this.closest('details').open = false"
                        @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </div>
        </div>
    </details>
</nav>
