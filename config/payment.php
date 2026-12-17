<?php
// Demo QR payment details for PRASH Furniture.
// Replace image paths with your own uploaded QR images in assets/img/ whenever ready.
if (!defined('PAYMENT_QR_CONFIG')) {
    define('PAYMENT_QR_CONFIG', [
        'eSewa QR' => [
            'label'       => 'eSewa Wallet QR',
            'account_name'=> 'PRASH Furniture (Demo Merchant)',
            'account_id'  => '9800000001',
            'qr_image'    => 'assets/img/qr-esewa.svg',
            'badge_color' => '#41a124',
            'hint'        => 'Scan with eSewa app, complete payment, and enter the 7–12 character Reference / Terminal ID shown on your eSewa receipt.'
        ],
        'Khalti QR' => [
            'label'       => 'Khalti Wallet QR',
            'account_name'=> 'PRASH Furniture (Demo Merchant)',
            'account_id'  => '9800000002',
            'qr_image'    => 'assets/img/qr-khalti.svg',
            'badge_color' => '#5c2d91',
            'hint'        => 'Scan with Khalti app, pay the exact order total, and enter the Transaction / Terminal ID below.'
        ],
        'Fonepay / Bank QR' => [
            'label'       => 'Fonepay / Mobile Banking QR',
            'account_name'=> 'PRASH Furniture Pvt. Ltd. (Demo)',
            'account_id'  => 'Global IME / Fonepay Merchant',
            'qr_image'    => 'assets/img/qr-fonepay.svg',
            'badge_color' => '#b3052b',
            'hint'        => 'Scan from any Nepali mobile banking app via Fonepay and enter the Trace / Terminal ID from your payment slip.'
        ],
    ]);
}
