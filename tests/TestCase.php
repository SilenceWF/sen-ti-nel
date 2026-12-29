<?php

namespace Tests;

use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use App\Packs\PackLoader;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Install the public demo pack (fictional company) as test data. */
    protected function installDemo(): void
    {
        app(PackLoader::class)->install(base_path('packs/demo'));
        app(Settings::class)->flush();
    }

    protected function person(string $local): User
    {
        return User::where('email', str_contains($local, '@') ? $local : $local.'@helios-foods.example')->firstOrFail();
    }

    protected function department(string $key): Department
    {
        return Department::where('key', $key)->firstOrFail();
    }

    protected function site(string $key): Site
    {
        return Site::where('key', $key)->firstOrFail();
    }

    protected function enableMail(): void
    {
        config(['mail.default' => 'smtp', 'mail.from.address' => 'sentinel@helios-foods.example']);
        app(Settings::class)->set('mail', ['sending_enabled' => true]);
        app(Settings::class)->flush();
    }
}
