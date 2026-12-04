<!DOCTYPE html>
<html class="h-full" data-kt-theme="true" data-kt-theme-mode="light" dir="ltr" lang="en">

<head>
    @include('layouts.partials.head')
    @stack('styles')
    @livewireStyles
</head>

<body class="demo1 kt-sidebar-fixed kt-header-fixed flex h-full bg-background text-base text-foreground antialiased">
    <livewire:shared.theme-toggle />

    <!-- Page -->
    <!-- Main -->
    <div class="flex grow">

        @persist('sidebar')
            <livewire:demo1.sidebar />
        @endpersist

        <!-- Wrapper -->
        <div class="kt-wrapper flex grow flex-col">
            @persist('mega-menu')
                <livewire:demo1.header />
            @endpersist

            <!-- Content -->
            <main class="grow pt-5" id="content" role="content">
                {{ $slot }}
            </main>
            <!-- End of Content -->

            <livewire:demo1.footer />
        </div>
        <!-- End of Wrapper -->
    </div>
    <!-- End of Main -->
    <!-- End of Page -->

    <livewire:toast />
    <script>
        function syncSidebarActiveMenu() {
            const normalize = (path) => {
                if (!path) return '/';
                const cleaned = path.replace(/\/+$/, '');
                return cleaned === '' ? '/' : cleaned;
            };

            const currentPath = normalize(window.location.pathname);

            document.querySelectorAll('#sidebar_menu a.kt-menu-link').forEach((link) => {
                const item = link.closest('.kt-menu-item');
                if (!item || !item.querySelector(':scope > a.kt-menu-link')) return;

                const href = normalize(new URL(link.getAttribute('href'), window.location.origin).pathname);
                const isDashboard = href === '/dashboard';
                const isActive = isDashboard
                    ? currentPath === href
                    : currentPath === href || currentPath.startsWith(`${href}/`);

                item.classList.toggle('active', isActive);
            });
        }

        document.addEventListener('DOMContentLoaded', syncSidebarActiveMenu);
        document.addEventListener('livewire:navigated', () => {
            syncSidebarActiveMenu();

            setTimeout(() => {
                window.RichEditor?.initAll();
            }, 150);
        });
    </script>
    @include('layouts.partials.scripts')
    @stack('scripts')
    @livewireScripts
    @vite(['resources/js/rich-editor.js'])
</body>

</html>
