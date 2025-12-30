<?php

namespace App\Models\Api;

use CodeIgniter\Model;

class AuthModel extends Model
{
    protected $table            = 'members';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'object';
    

    public function createNewDeviceInfo($inputData)
    {
        return $this->db->table('member_devices')
                ->insert($inputData);
    }
   
 
     
}
