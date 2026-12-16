<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->profile(isSimple: false)
            ->brandName('SIPADA — BPS Lubuklinggau')
            ->font('Inter', url: asset('fonts/filament/filament/inter/index.css'))
            ->spa()
            ->colors([
                'primary' => Color::hex('#0B4F8A'),
                'success' => Color::hex('#15803D'),
                'warning' => Color::hex('#B45309'),
                'danger' => Color::hex('#B91C1C'),
                'info' => Color::hex('#C2410C'),
            ])
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('15rem')
            ->maxContentWidth(Width::SevenExtraLarge)
            ->globalSearchKeyBindings(['ctrl+k', 'command+k'])
            ->navigationGroups([
                NavigationGroup::make('Persuratan'),
                NavigationGroup::make('Master Data'),
                NavigationGroup::make('Sistem'),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => new HtmlString(<<<'HTML'
                    <style>
                        :root {
                            --font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
                        }
                        body {
                            background-color: #F8FAFC;
                        }
                        .fi-main {
                            padding-top: 0.75rem !important;
                        }
                        .fi-header {
                            margin-bottom: 0.75rem !important;
                        }
                        .dark body {
                            background-color: #0B1220;
                        }
                        .fi-section, .fi-wi-stats-overview-stat, .fi-ta-ctn {
                            border-radius: 12px !important;
                            box-shadow: none !important;
                            border: 1px solid #E5E7EB !important;
                            transition: box-shadow 150ms ease;
                        }
                        .fi-section:hover, .fi-wi-stats-overview-stat:hover {
                            box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05) !important;
                        }
                        .dark .fi-section, .dark .fi-wi-stats-overview-stat, .dark .fi-ta-ctn {
                            background-color: #111827 !important;
                            border-color: #1F2937 !important;
                        }
                        .fi-ta-table thead {
                            position: sticky;
                            top: 0;
                            z-index: 10;
                        }
                        .fi-ta-pagination {
                            position: sticky;
                            bottom: 0;
                            z-index: 10;
                            background-color: #FFFFFF;
                            border-top: 1px solid #E5E7EB;
                        }
                        .dark .fi-ta-pagination {
                            background-color: #111827;
                            border-top-color: #1F2937;
                        }
                        @media (min-width: 1024px) {
                            .fi-sidebar-header {
                                height: 2.5rem !important;
                                min-height: 2.5rem !important;
                                padding-top: 0 !important;
                                padding-bottom: 0 !important;
                            }
                            .fi-sidebar-nav {
                                padding-top: 0 !important;
                                padding-bottom: 0.25rem !important;
                                gap: 0.25rem !important;
                            }
                            .fi-sidebar-group {
                                gap: 0.0625rem !important;
                            }
                            .fi-sidebar-group-btn {
                                padding-top: 0.2rem !important;
                                padding-bottom: 0.2rem !important;
                            }
                            .fi-sidebar-group-items {
                                gap: 0.0625rem !important;
                            }
                            .fi-sidebar-item-button {
                                padding-top: 0.25rem !important;
                                padding-bottom: 0.25rem !important;
                                min-height: 30px !important;
                            }
                        }
                        .fi-ta-table tbody tr:nth-child(even) {
                            background-color: rgba(248, 250, 252, 0.7);
                        }
                        .dark .fi-ta-table tbody tr:nth-child(even) {
                            background-color: rgba(31, 41, 55, 0.35);
                        }
                        .fi-btn {
                            border-radius: 8px !important;
                            min-height: 40px;
                        }
                        .fi-input-wrp, .fi-select-input {
                            min-height: 40px;
                        }
                        .font-mono-nomor {
                            font-family: var(--font-mono) !important;
                            font-variant-numeric: tabular-nums;
                        }
                        .sipada-nomor-stat {
                            white-space: nowrap !important;
                            font-size: 11px !important;
                            letter-spacing: -0.02em;
                            display: inline-block;
                        }
                        @media (max-width: 767px) {
                            .fi-btn, .fi-sidebar-item-button {
                                min-height: 44px;
                            }
                            .fi-main {
                                padding-bottom: 72px;
                            }
                        }
                        @media (min-width: 1024px) {
                            .fi-sidebar {
                                position: relative;
                            }
                            #sipada-sidebar-resizer {
                                position: fixed;
                                top: 0;
                                bottom: 0;
                                width: 6px;
                                cursor: col-resize;
                                z-index: 40;
                                background: transparent;
                                transition: background-color 150ms ease;
                            }
                            #sipada-sidebar-resizer:hover,
                            #sipada-sidebar-resizer.resizing {
                                background: rgba(11, 79, 138, 0.35);
                            }
                        }
                    </style>
                HTML)
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn () => new HtmlString(<<<'HTML'
                    <script>
                        (function () {
                            const KEY = 'sipada_sidebar_width';
                            function initSidebarResizer() {
                                const sidebar = document.querySelector('.fi-sidebar');
                                if (!sidebar || window.innerWidth < 1024) return;
                                const saved = localStorage.getItem(KEY);
                                if (saved) {
                                    sidebar.style.width = saved + 'px';
                                    sidebar.style.setProperty('--sidebar-width', saved + 'px');
                                }
                                let resizer = document.getElementById('sipada-sidebar-resizer');
                                if (!resizer) {
                                    resizer = document.createElement('div');
                                    resizer.id = 'sipada-sidebar-resizer';
                                    document.body.appendChild(resizer);
                                }
                                const syncPos = () => {
                                    const rect = sidebar.getBoundingClientRect();
                                    resizer.style.left = (rect.right - 3) + 'px';
                                };
                                syncPos();
                                let dragging = false;
                                resizer.onmousedown = (e) => {
                                    dragging = true;
                                    resizer.classList.add('resizing');
                                    document.body.style.userSelect = 'none';
                                    e.preventDefault();
                                };
                                window.addEventListener('mousemove', (e) => {
                                    if (!dragging) return;
                                    const w = Math.min(380, Math.max(180, e.clientX));
                                    sidebar.style.width = w + 'px';
                                    sidebar.style.setProperty('--sidebar-width', w + 'px');
                                    localStorage.setItem(KEY, String(w));
                                    syncPos();
                                });
                                window.addEventListener('mouseup', () => {
                                    if (!dragging) return;
                                    dragging = false;
                                    resizer.classList.remove('resizing');
                                    document.body.style.userSelect = '';
                                });
                            }
                            document.addEventListener('DOMContentLoaded', initSidebarResizer);
                            document.addEventListener('livewire:navigated', initSidebarResizer);
                        })();
                    </script>
                HTML)
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
