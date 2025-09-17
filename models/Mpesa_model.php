<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Mpesa_model extends CI_Model {

    private $consumer_key;
    private $consumer_secret;
    private $base_url;
    private $shortcode;
    private $passkey;
    private $callback_url;
    private $transaction_type;
    private $account_reference;
    private $timeout_url;
    private $result_url;
    private $log_file;

    public function __construct() {
        parent::__construct();
        $this->load->config('mpesa');

        $env = $this->config->item('mpesa_environment');
        $this->consumer_key = $this->config->item('mpesa_consumer_key');
        $this->consumer_secret = $this->config->item('mpesa_consumer_secret');
        $this->base_url = $this->config->item('mpesa_base_url')[$env];
        $this->shortcode = $this->config->item('mpesa_shortcode');
        $this->passkey = $this->config->item('mpesa_passkey');
        $this->callback_url = $this->config->item('mpesa_callback_url');
        $this->transaction_type = $this->config->item('mpesa_transaction_type');
        $this->account_reference = $this->config->item('mpesa_account_reference');
        $this->timeout_url = $this->config->item('mpesa_timeout_url');
        $this->result_url = $this->config->item('mpesa_result_url');
        $this->log_file = $this->config->item('mpesa_log_file');
    }

    private function log($message) {
        $date = date('Y-m-d H:i:s');
        error_log("[$date] $message\n", 3, $this->log_file);
    }

    public function get_access_token() {
        $url = $this->base_url . '/oauth/v1/generate?grant_type=client_credentials';
        $credentials = base64_encode($this->consumer_key . ':' . $this->consumer_secret);

        $headers = [
            "Authorization: Basic $credentials"
        ];

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            $this->log("Error getting access token: $err");
            return false;
        } else {
            $result = json_decode($response);
            if (isset($result->access_token)) {
                $this->log("Access token obtained");
                return $result->access_token;
            } else {
                $this->log("Failed to get access token: $response");
                return false;
            }
        }
    }

    public function initiate_stk_push($phone, $amount, $reference = null, $description = 'Payment') {
        $access_token = $this->get_access_token();
        if (!$access_token) {
            return ['status' => false, 'message' => 'Failed to get access token'];
        }

        $timestamp = date('YmdHis');
        $password = base64_encode($this->shortcode . $this->passkey . $timestamp);

        $callback_url = $this->callback_url;

        $stk_push_payload = [
            'BusinessShortCode' => $this->shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => $this->transaction_type,
            'Amount' => $amount,
            'PartyA' => $phone,
            'PartyB' => $this->shortcode,
            'PhoneNumber' => $phone,
            'CallBackURL' => $callback_url,
            'AccountReference' => $reference ? $reference : $this->account_reference,
            'TransactionDesc' => $description
        ];

        $url = $this->base_url . '/mpesa/stkpush/v1/processrequest';

        $headers = [
            "Authorization: Bearer $access_token",
            "Content-Type: application/json"
        ];

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($stk_push_payload));
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            $this->log("STK Push error: $err");
            return ['status' => false, 'message' => $err];
        } else {
            $result = json_decode($response, true);
            $this->log("STK Push response: " . print_r($result, true));
            if (isset($result['ResponseCode']) && $result['ResponseCode'] == '0') {
                return ['status' => true, 'CheckoutRequestID' => $result['CheckoutRequestID'], 'message' => 'STK Push initiated'];
            } else {
                return ['status' => false, 'message' => $result['errorMessage'] ?? 'STK Push failed'];
            }
        }
    }
}
