<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::all()->groupBy('group');

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'settings' => 'required|array',
            'settings.*' => 'nullable|string',
            'settings.delivery_fee' => 'required|numeric|min:0',
            'settings.free_delivery_min_order' => 'required|numeric|min:0',
            'payment_methods_cb' => 'required|array|min:1',
            'payment_methods_cb.*' => [Rule::in(Setting::METHODS)],
        ]);

        $settings = $request->only('settings')['settings'];
        $settings['payment_methods'] = json_encode($request->payment_methods_cb);
        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => $request->input("groups.{$key}", 'general')]
            );
        }

        ActivityLogger::logAction('updated', 'Settings', null, 'Updated system settings');

        return redirect()->route('admin.settings.index')->with('success', 'Settings updated successfully.');
    }
}
