<?php defined('BASEPATH') or exit('No direct script access allowed');

/* ----------------------------------------------------------------------------
 * Easy!Appointments - Online Appointment Scheduler
 *
 * @package     EasyAppointments
 * @author      A.Tselegidis <alextselegidis@gmail.com>
 * @copyright   Copyright (c) Alex Tselegidis
 * @license     https://opensource.org/licenses/GPL-3.0 - GPLv3
 * @link        https://easyappointments.org
 * @since       v1.0.0
 * ---------------------------------------------------------------------------- */

/**
 * Validate a date time value.
 *
 * @param string $value Validation value.
 *
 * @return bool Returns the validation result.
 */
function validate_datetime(string $value): bool
{
    $date_time = DateTime::createFromFormat('Y-m-d H:i:s', $value);

    return (bool) $date_time;
}

/**
 * Telefon numarasını karşılaştırma için normalize et (son 10 hane).
 */
function normalize_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone);

    if ($digits === '') {
        return '';
    }

    if (str_starts_with($digits, '00')) {
        $digits = substr($digits, 2);
    }

    if (strlen($digits) >= 10) {
        return substr($digits, -10);
    }

    return $digits;
}

/**
 * Normalize edilmiş telefonu Türkiye formatında sakla (0XXXXXXXXXX).
 */
function format_phone_tr(string $normalized_phone): string
{
    if (strlen($normalized_phone) === 10) {
        return '0' . $normalized_phone;
    }

    return $normalized_phone;
}
