<?php
// Protezly sanal ofis ayarları. Bu dosya tarayıcıdan okunamaz (PHP olarak çalışır).
return [
    // Ofise giriş şifresi. Mutlaka değiştir.
    'password' => 'BURAYA-GUCLU-BIR-SIFRE-YAZ',

    // https://platform.claude.com adresinden alınan Anthropic API anahtarı (sk-ant-...).
    'anthropic_api_key' => '',

    // Model. Varsayılan Claude Opus 5.5 (en iyi yazı kalitesi, ~1 $/gün).
    // Çok daha ucuz seçenek: 'claude-haiku-5-5' (~0,05 $/gün), ya da 'claude-sonnet-5-5'.
    'model' => 'claude-opus-5-5',
    'effort' => 'low',            // low | medium | high

    // Günlük en fazla Claude çağrısı (masrafa karşı sigorta).
    'daily_ai_limit' => 300,

    // Cron için gizli anahtar: cron.php?token=BU_DEGER&vardiya=sabah
    'cron_token' => 'BURAYA-RASTGELE-UZUN-BIR-ANAHTAR-YAZ',

    'timezone' => 'Europe/Istanbul',
];
