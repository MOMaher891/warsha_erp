<?php

use App\Models\Setting;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

if (!function_exists('setting')) {
    /**
     * Get or set setting values.
     */
    function setting($key, $default = null)
    {
        return Setting::get($key, $default);
    }
}

if (!function_exists('format_money')) {
    /**
     * Format monetary amounts in EGP with Arabic currency symbol.
     */
    function format_money($amount, $showCurrency = true)
    {
        $formatted = number_format((float) $amount, 2, '.', ',');
        if (setting('use_indic_digits', false)) {
            $formatted = to_arabic_indic_digits($formatted);
        }
        return $showCurrency ? $formatted . ' ج.م' : $formatted;
    }
}

if (!function_exists('format_qty')) {
    /**
     * Format quantities with optional unit.
     */
    function format_qty($qty, $unit = null)
    {
        $formatted = rtrim(rtrim(number_format((float) $qty, 3, '.', ','), '0'), '.');
        if (empty($formatted)) {
            $formatted = '0';
        }
        if (setting('use_indic_digits', false)) {
            $formatted = to_arabic_indic_digits($formatted);
        }
        return $unit ? $formatted . ' ' . $unit : $formatted;
    }
}

if (!function_exists('format_date')) {
    /**
     * Format dates into dd/mm/yyyy.
     */
    function format_date($date)
    {
        if (empty($date)) {
            return '—';
        }
        if (!$date instanceof \Carbon\Carbon) {
            $date = \Carbon\Carbon::parse($date);
        }
        $formatted = $date->format('d/m/Y');
        if (setting('use_indic_digits', false)) {
            $formatted = to_arabic_indic_digits($formatted);
        }
        return $formatted;
    }
}

if (!function_exists('to_arabic_indic_digits')) {
    /**
     * Convert western digits to Arabic-Indic digits if configured.
     */
    function to_arabic_indic_digits($str)
    {
        $western = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $indic   = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        return str_replace($western, $indic, (string) $str);
    }
}

if (!function_exists('audit_log')) {
    /**
     * Helper to write structured audit logs.
     */
    function audit_log($action, $module, $entity = null, $description = null, $old = null, $new = null)
    {
        try {
            AuditLog::create([
                'user_id'     => Auth::id(),
                'action'      => $action,
                'module'      => $module,
                'entity_type' => $entity ? get_class($entity) : null,
                'entity_id'   => $entity ? $entity->id : null,
                'description' => $description,
                'old_values'  => $old,
                'new_values'  => $new,
                'ip_address'  => request()->ip() ?? '127.0.0.1',
                'user_agent'  => request()->userAgent() ?? 'System',
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Audit log failed: ' . $e->getMessage());
        }
    }
}
