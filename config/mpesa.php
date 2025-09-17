<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| M-Pesa Configuration
|--------------------------------------------------------------------------
|
| Configuration for M-Pesa API integration
|
*/

// M-Pesa API Credentials
$config['mpesa_consumer_key'] = 'your_consumer_key_here';
$config['mpesa_consumer_secret'] = 'your_consumer_secret_here';

// M-Pesa Environment (sandbox or production)
$config['mpesa_environment'] = 'sandbox'; // Change to 'production' for live

// M-Pesa API URLs
$config['mpesa_base_url'] = array(
    'sandbox' => 'https://sandbox.safaricom.co.ke',
    'production' => 'https://api.safaricom.co.ke'
);

// M-Pesa Shortcode (Paybill or Till Number)
$config['mpesa_shortcode'] = 'your_shortcode_here';

// M-Pesa Passkey (for STK Push)
$config['mpesa_passkey'] = 'your_passkey_here';

// Callback URL for M-Pesa responses
$config['mpesa_callback_url'] = base_url('mpesa/callback');

// Transaction Type
$config['mpesa_transaction_type'] = 'CustomerPayBillOnline';

// Account Reference (for Paybill)
$config['mpesa_account_reference'] = 'POS Payment';

// Timeout and Result URLs
$config['mpesa_timeout_url'] = base_url('mpesa/timeout');
$config['mpesa_result_url'] = base_url('mpesa/result');

// Logging
$config['mpesa_log_file'] = APPPATH . 'logs/mpesa.log';
$config['mpesa_log_level'] = 'INFO'; // DEBUG, INFO, ERROR

// STK Push settings
$config['mpesa_stk_push_timeout'] = 30; // seconds to wait for user input
$config['mpesa_stk_push_max_retries'] = 3; // max retries for status check
$config['mpesa_stk_push_retry_interval'] = 10; // seconds between retries
