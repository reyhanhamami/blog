<?php

namespace App\Support;

use App\Models\Setting;

/** Optional organisation contact details shown in the public footer. */
class ContactSettings
{
    /** key => [label, maximum length, help] */
    public const FIELDS = [
        'contact_company' => ['Nama perusahaan/organisasi', 160, ''],
        'contact_address' => ['Alamat', 500, 'Baris baru dipertahankan.'],
        'contact_phone' => ['Nomor telepon', 30, 'Contoh format: 021 0000 0000 atau +62 21 0000 0000.'],
        'contact_whatsapp' => ['Nomor WhatsApp', 30, 'Awali dengan 0, 62, atau kode negara, misalnya +62.'],
        'contact_email' => ['Email', 191, ''],
        'contact_hours' => ['Jam operasional', 200, 'Contoh format: Senin–Jumat, 09.00–17.00.'],
        'contact_maps_url' => ['URL Google Maps', 2048, 'Tautan https dari tombol Bagikan di Google Maps.'],
        'contact_url' => ['Alamat halaman kontak', 2048, 'Tujuan tautan Hubungi Kami, misalnya /contact. Kosongkan untuk memakai halaman contact bila sudah terbit.'],
    ];

    private const MAPS_PATTERN = '~\Ahttps://(?:maps\.app\.goo\.gl/|goo\.gl/maps/|maps\.google\.[a-z]{2,3}(?:\.[a-z]{2})?/|(?:www\.)?google\.[a-z]{2,3}(?:\.[a-z]{2})?/maps(?:[/?]|\z))[^\s<>"]*\z~i';

    public static function rules(): array
    {
        $rules = [];
        foreach (self::FIELDS as $key => [, $maximum]) {
            $rules[$key] = ['sometimes', 'nullable', 'string', 'max:'.$maximum];
        }
        $digits = fn (string $message, callable $valid) => function (string $attribute, mixed $value, callable $fail) use ($message, $valid) {
            if (! is_string($value) || ! $valid($value)) {
                $fail($message);
            }
        };
        $rules['contact_phone'][] = $digits('Nomor telepon berisi 5–15 angka dan hanya boleh memakai spasi, tanda hubung, titik, kurung, atau + di awal.', fn ($value) => self::digits($value) !== null);
        $rules['contact_whatsapp'][] = $digits('Gunakan nomor WhatsApp yang valid, diawali 0, 62, atau kode negara dengan tanda +.', fn ($value) => self::whatsappNumber($value) !== null);
        $rules['contact_email'][] = 'email:rfc';
        $rules['contact_url'][] = 'regex:'.HomeSections::LINK_PATTERN;
        $rules['contact_maps_url'][] = 'regex:'.self::MAPS_PATTERN;

        return $rules;
    }

    public static function messages(): array
    {
        return ['contact_email.email' => 'Gunakan alamat email yang valid.', 'contact_url.regex' => 'Gunakan alamat internal seperti /contact atau URL http/https.', 'contact_maps_url.regex' => 'Gunakan tautan https dari Google Maps.'];
    }

    public static function values(): array
    {
        return array_map(fn ($key) => trim(Setting::valueFor($key)), array_combine(array_keys(self::FIELDS), array_keys(self::FIELDS)));
    }

    /**
     * Rows ready for the footer: icon, label, text and an optional safe link.
     * Empty fields are left out; values saved outside the form are validated again here.
     */
    public static function items(): array
    {
        $values = self::values();
        $maps = preg_match(self::MAPS_PATTERN, $values['contact_maps_url']) === 1 ? $values['contact_maps_url'] : null;
        $items = [];
        if ($values['contact_address'] !== '' || $maps) {
            $items[] = ['icon' => 'pin', 'label' => 'Alamat', 'text' => $values['contact_address'] ?: 'Lihat di Google Maps', 'url' => $maps, 'external' => true];
        }
        if ($values['contact_phone'] !== '') {
            $phone = self::digits($values['contact_phone']);
            $items[] = ['icon' => 'phone', 'label' => 'Telepon', 'text' => $values['contact_phone'], 'url' => $phone ? 'tel:'.$phone : null, 'external' => false];
        }
        if ($number = self::whatsappNumber($values['contact_whatsapp'])) {
            $items[] = ['icon' => 'whatsapp', 'label' => 'WhatsApp', 'text' => $values['contact_whatsapp'], 'url' => 'https://wa.me/'.$number, 'external' => true];
        }
        if (filter_var($values['contact_email'], FILTER_VALIDATE_EMAIL)) {
            $items[] = ['icon' => 'mail', 'label' => 'Email', 'text' => $values['contact_email'], 'url' => 'mailto:'.str_replace('%40', '@', rawurlencode($values['contact_email'])), 'external' => false];
        }
        if ($values['contact_hours'] !== '') {
            $items[] = ['icon' => 'clock', 'label' => 'Jam operasional', 'text' => $values['contact_hours'], 'url' => null, 'external' => false];
        }

        return $items;
    }

    /** Dialable digits with an optional leading plus, or null when the text is not a phone number. */
    private static function digits(string $value): ?string
    {
        if (preg_match('/\A\+?[0-9 ().-]+\z/', trim($value)) !== 1) {
            return null;
        }
        $digits = preg_replace('/\D/', '', $value);

        return strlen($digits) >= 5 && strlen($digits) <= 15 ? (str_starts_with(trim($value), '+') ? '+' : '').$digits : null;
    }

    /** International number without a plus, as wa.me requires. Local 08... numbers are Indonesian. */
    private static function whatsappNumber(string $value): ?string
    {
        $number = self::digits($value);
        if ($number === null) {
            return null;
        }
        $number = match (true) {
            str_starts_with($number, '+') => substr($number, 1),
            str_starts_with($number, '0') => '62'.substr($number, 1),
            str_starts_with($number, '62') => $number,
            default => '',
        };

        return preg_match('/\A[1-9][0-9]{7,14}\z/', $number) === 1 ? $number : null;
    }
}
