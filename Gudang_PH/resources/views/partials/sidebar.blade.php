@php
    $user = auth()->user();

    $menu = [
        ['group' => 'Utama'],
        ['label' => 'Dasbor', 'route' => 'dasbor', 'icon' => 'grid', 'permission' => 'dashboard.view'],

        ['group' => 'Inventaris'],
        ['label' => 'Kategori', 'route' => 'kategori', 'icon' => 'tag', 'permission' => 'kategori.view'],
        ['label' => 'Barang', 'route' => 'barang', 'icon' => 'box', 'permission' => 'barang.view'],
        ['label' => 'Barang Masuk', 'route' => 'barang-masuk', 'icon' => 'arrow-down-circle', 'permission' => 'barang_masuk.view'],
        ['label' => 'Barang Keluar', 'route' => 'barang-keluar', 'icon' => 'arrow-up-circle', 'permission' => 'barang_keluar.view'],
        ['label' => 'Stok Opname', 'route' => 'stok-opname', 'icon' => 'clipboard-check', 'permission' => 'stok_opname.view'],
        ['label' => 'Ruangan', 'route' => 'ruangan', 'icon' => 'box', 'permission' => 'ruangan.view'],
        ['label' => 'Pindah Barang', 'route' => 'pindah-barang', 'icon' => 'file-text', 'permission' => 'pindah_barang.view'],

        ['group' => 'Laporan'],
        ['label' => 'Log Tambah', 'route' => 'log-tambah', 'icon' => 'file-text', 'permission' => 'log_tambah.view'],
        ['label' => 'Log Edit', 'route' => 'log-edit', 'icon' => 'file-text', 'permission' => 'log_edit.view'],
        ['label' => 'Log Hapus', 'route' => 'log-hapus', 'icon' => 'file-text', 'permission' => 'log_hapus.view'],

        ['group' => 'ADMIN'],
        ['label' => 'Akun', 'route' => 'admin.akun.index', 'icon' => 'file-text', 'permission' => 'akun.manage'],
        ['label' => 'Log Reset Akun', 'route' => 'admin.akun.log-reset', 'icon' => 'file-text', 'permission' => 'akun.manage'],
        ['label' => 'Log Hapus Akun', 'route' => 'admin.akun.log-hapus', 'icon' => 'file-text', 'permission' => 'akun.manage'],
    ];
@endphp

<aside id="sidebar" class="sidebar">
    <div class="sidebar__logo" aria-label="{{ $systemName }}">
        <div class="sidebar__logo-mark">
            <img src="{{ $websiteLogoUrl }}" alt="Logo Website" class="sidebar__logo-img">
        </div>
    </div>

    <nav class="sidebar__nav" aria-label="Navigasi utama">
        @php $groupShown = false; @endphp
        @foreach ($menu as $item)
            @if (isset($item['group']))
                @php
                    $groupShown = collect($menu)
                        ->filter(fn ($menuItem) => ! isset($menuItem['group']))
                        ->contains(fn ($menuItem) => match ($item['group']) {
                            'Utama' => $menuItem['permission'] === 'dashboard.view' && $user?->hasPermission($menuItem['permission']),
                            'Inventaris' => in_array($menuItem['permission'], ['kategori.view', 'barang.view', 'barang_masuk.view', 'barang_keluar.view', 'stok_opname.view', 'ruangan.view', 'pindah_barang.view'], true) && $user?->hasPermission($menuItem['permission']),
                            'Laporan' => in_array($menuItem['permission'], ['log_tambah.view', 'log_edit.view', 'log_hapus.view'], true) && $user?->hasPermission($menuItem['permission']),
                            'ADMIN' => $menuItem['permission'] === 'akun.manage' && $user?->hasPermission($menuItem['permission']),
                            default => false,
                        });
                @endphp

                @if ($groupShown)
                    <p class="sidebar__group-label">{{ $item['group'] }}</p>
                @endif
            @elseif ($user?->hasPermission($item['permission']))
                @php
                    if ($item['route'] === 'kategori') {
                        $active = request()->routeIs('kategori', 'kategori.tambah', 'kategori.edit');
                    } elseif ($item['route'] === 'barang') {
                        $active = request()->routeIs('barang', 'barang.tambah', 'barang.edit');
                    } elseif ($item['route'] === 'barang-masuk') {
                        $active = request()->routeIs('barang-masuk', 'barang-masuk.tambah', 'barang-masuk.edit');
                    } elseif ($item['route'] === 'barang-keluar') {
                        $active = request()->routeIs('barang-keluar', 'barang-keluar.tambah', 'barang-keluar.edit');
                    } elseif ($item['route'] === 'stok-opname') {
                        $active = request()->routeIs('stok-opname', 'stok-opname.tambah', 'stok-opname.edit');
                    } elseif ($item['route'] === 'ruangan') {
                        $active = request()->routeIs('ruangan', 'ruangan.tambah');
                    } elseif ($item['route'] === 'pindah-barang') {
                        $active = request()->routeIs('pindah-barang', 'pindah-barang.tambah');
                    } elseif ($item['route'] === 'admin.akun.index') {
                        $active = request()->routeIs('admin.akun.index', 'admin.akun.detail');
                    } else {
                        $active = request()->routeIs($item['route']);
                    }
                @endphp
                <a href="{{ route($item['route']) }}" class="sidebar__link {{ $active ? 'sidebar__link--active' : '' }}">
                    <span class="sidebar__icon">
                        @include('partials.icons.' . $item['icon'])
                    </span>
                    <span class="sidebar__label">{{ $item['label'] }}</span>
                </a>
            @endif
        @endforeach
    </nav>
</aside>
