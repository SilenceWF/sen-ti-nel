<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SiteController extends Controller
{
    public function index()
    {
        return view('admin.sites', ['sites' => Site::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120|unique:sites,name']);
        $key = Str::slug($data['name']) ?: 'site';
        $key = Site::where('key', $key)->exists() ? $key.'-'.Str::lower(Str::random(4)) : $key;
        $site = Site::create(['key' => $key, 'name' => $data['name']]);
        Audit::log('site.created', $site);

        return back()->with('status', __('ui.saved'));
    }

    public function update(Request $request, Site $site)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120', Rule::unique('sites', 'name')->ignore($site->id)]]);
        $site->update(['name' => $data['name'], 'is_active' => $request->boolean('is_active')]);
        Audit::log('site.updated', $site, ['active' => $site->is_active]);

        return back()->with('status', __('ui.saved'));
    }
}
