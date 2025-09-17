<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Mpesa extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('mpesa_model');
        $this->load->model('transactions_model');
        $this->load->config('mpesa');
    }

    public function callback() {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);

        // Log the callback
        $this->log_callback($data);

        if (isset($data['Body']['stkCallback'])) {
            $callback_data = $data['Body']['stkCallback'];

            $merchant_request_id = $callback_data['MerchantRequestID'];
            $checkout_request_id = $callback_data['CheckoutRequestID'];
            $result_code = $callback_data['ResultCode'];
            $result_desc = $callback_data['ResultDesc'];

            if ($result_code == 0) {
                // Successful payment
                $callback_metadata = $callback_data['CallbackMetadata']['Item'];

                $amount = 0;
                $mpesa_receipt_number = '';
                $transaction_date = '';
                $phone_number = '';

                foreach ($callback_metadata as $item) {
                    switch ($item['Name']) {
                        case 'Amount':
                            $amount = $item['Value'];
                            break;
                        case 'MpesaReceiptNumber':
                            $mpesa_receipt_number = $item['Value'];
                            break;
                        case 'TransactionDate':
                            $transaction_date = $item['Value'];
                            break;
                        case 'PhoneNumber':
                            $phone_number = $item['Value'];
                            break;
                    }
                }

                // Update transaction status
                $this->update_transaction_status($checkout_request_id, 'completed', $mpesa_receipt_number, $amount, $phone_number);

            } else {
                // Failed payment
                $this->update_transaction_status($checkout_request_id, 'failed', '', 0, '', $result_desc);
            }
        }

        // Respond to M-Pesa
        echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }

    public function timeout() {
        // Handle timeout
        $this->log_callback(['type' => 'timeout', 'data' => $_POST]);
        echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }

    public function result() {
        // Handle result
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        $this->log_callback(['type' => 'result', 'data' => $data]);
        echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }

    private function log_callback($data) {
        $log_file = $this->config->item('mpesa_log_file');
        $date = date('Y-m-d H:i:s');
        error_log("[$date] Callback: " . print_r($data, true) . "\n", 3, $log_file);
    }

    private function update_transaction_status($checkout_request_id, $status, $receipt_number = '', $amount = 0, $phone = '', $error_message = '') {
    // Find transaction by checkout_request_id
    $this->db->where('ext_data', $checkout_request_id);
    // Important: Use the correct table name 'geopos_transactions'
    $transaction = $this->db->get('geopos_transactions')->row();

    if ($transaction) {
        // Only proceed if the transaction is still in a 'Pending' state to prevent double-processing
        if ($transaction->status == 'Pending') {
            
            $final_status = ($status == 'completed') ? 'Success' : 'Failed';

            $update_data = ['status' => $final_status];
            $amount_float = (float)$amount;
            if ($final_status == 'Success') {
                $update_data['note'] = "M-Pesa Confirmed. Receipt: $receipt_number";

                // --- CORE LOGIC TO FINALIZE THE SALE ---

                // 1. Update the main invoice status to 'Paid' and record the paid amount
                $this->db->set('status', 'paid');
                $this->db->set('pamnt', "pamnt + " . $amount_float, FALSE);
                $this->db->where('id', $transaction->tid);
                $this->db->update('geopos_invoices');

                // 2. Update the account balance
                $this->db->set('lastbal', "lastbal + " . $amount_float, FALSE);
                $this->db->where('id', $transaction->acid);
                $this->db->update('geopos_accounts');

                // --- END OF CORE LOGIC ---

            } else { //If status is 'failed'
                $update_data['note'] = "M-Pesa Payment Failed: $error_message";
            }

            // Update the transaction record itself
            $this->db->where('id', $transaction->id);
            $this->db->update('geopos_transactions', $update_data);

            // Log the successful update
            $this->log_callback(['transaction_update' => ['id' => $transaction->id, 'status' => $final_status]]);
        }
    }
}

}