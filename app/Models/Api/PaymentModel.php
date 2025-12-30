<?php

namespace App\Models\Api;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table            = 'payment_transactions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'object'; 




    public function savePayment($orderData)
    {
        $this->db->table($this->table)
                ->insert($orderData);
    }

    public function getPaymentByOrderId($orderId)
    {
        return $this->db->table($this->table)
                ->where('order_id', $orderId)
                ->orWhere('gateway_order_id', $orderId)
                ->get()->getRow();
    }

    public function updatePayment($orderId, $status, $transId, $rawResponse)
    {
        $this->db->table($this->table)
                ->set('payment_status', $status)
                ->set('transaction_id', $transId)
                ->set('raw_response', $rawResponse)
                ->where('order_id', $orderId)
                ->orWhere('gateway_order_id', $orderId)
                ->update();
    }
}
