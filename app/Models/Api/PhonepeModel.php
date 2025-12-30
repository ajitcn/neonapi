<?php

namespace App\Models\Api;

use CodeIgniter\Model;

class PhonepeModel extends Model
{
     
   /**
    *
    * payment gateway config
    *
    */
   public function getConfigData()
   {
       return $this->db->table('payment_gateways')
                        ->where('payment_gateway_name', 'Phonepe')
                        ->get()->getRow();
   }
   
}
