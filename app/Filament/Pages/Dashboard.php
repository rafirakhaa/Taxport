<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    public static function getNavigationLabel(): string
    {
        return 'Halaman Utama';
    }

    public function getTitle(): string | Htmlable
    {
        return 'Halaman Utama';
    }

    public function getHeading(): string | Htmlable
    {
        return 'Halaman Utama';
    }
}
