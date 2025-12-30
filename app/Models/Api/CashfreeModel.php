<?php

namespace App\Models\Api;

use CodeIgniter\Model;

class CashfreeModel extends Model
{
    protected $table            = 'cashfrees';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
   


   /**
    *
    * payment gateway config
    *
    */
   public function getConfigData()
   {
       return $this->db->table('payment_gateways')
                        ->where('payment_gateway_name', 'Cashfree')
                        ->get()->getRow();
   }


   
   
}
