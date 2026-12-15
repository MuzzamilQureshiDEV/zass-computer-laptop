<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->profile(isSimple: false) // owner can change their email/password from the top-right menu
            ->spa() // instant page switches inside the dashboard
            ->brandName('Zass Admin')
            ->brandLogo(asset('img/logo.svg'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('favicon.svg'))
            ->colors([
                // Zass palette: obsidian #111217 (primary), ice grey #DFE5EB, racing red #EF233C (accent).
                // 'info' stays a neutral blue: it marks order/product statuses, and red would read as an error.
                'primary' => Color::hex('#111217'),
                'info' => Color::Sky,
                'danger' => Color::Red,
                'success' => Color::Green,
                'warning' => Color::Amber,
                'gray' => Color::Slate,
            ])
            ->font('Inter')
            ->renderHook(
                \Filament\View\PanelsRenderHook::HEAD_END,
                fn () => new \Illuminate\Support\HtmlString('<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;600;700&display=swap">
                <style>
                    .fi-header-heading, .fi-section-header-heading, .fi-logo, .fi-simple-header-heading, .fi-wi-stats-overview-stat-value, .fi-modal-heading { font-family: "Oswald", "Arial Narrow", system-ui, sans-serif !important; }
                    body.fi-body, .fi-simple-layout { background-color: #F4F6F8 !important; }
                    .fi-header-heading, .fi-section-header-heading, .fi-logo, .fi-simple-header-heading { color: #111217 !important; }
                    .fi-sidebar-item-active > a, .fi-sidebar-item-active > button { background-color: #DFE5EB !important; box-shadow: inset 3px 0 0 #EF233C; }
                    .fi-sidebar-item-active .fi-sidebar-item-icon { color: #EF233C !important; }
                </style>'),
            )
            ->darkMode(false) // admin is always light
            ->maxContentWidth(MaxWidth::Full)
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications(false)
            ->navigationGroups([
                NavigationGroup::make('Sales'),
                NavigationGroup::make('Catalogue'),
                NavigationGroup::make('Website'),
            ])
            ->navigationItems([
                NavigationItem::make('View store')
                    ->url('/', shouldOpenInNewTab: true)
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->sort(99),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
