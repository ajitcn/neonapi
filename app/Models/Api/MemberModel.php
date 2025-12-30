<?php

namespace App\Models\Api;

use CodeIgniter\Model;

class MemberModel extends Model
{
    protected $table            = 'members';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'object';
    protected $allowedFields = ['primary_device_id', 'member_name', 'mobile_number', 'member_email', 'country', 'profile_image', 'created_at', 'updated_at', 'end_of_subscription', 'status'];



    public function createNewDeviceInfo($inputData)
    {
        return $this->db->table('member_devices')
                ->insert($inputData);
    }


    /**
     *
     * save otp data
     *
     */
    public function saveMemberOTP($inputData)
    {
        return $this->db->table('otp_trackings')
                ->insert($inputData);
    }

    /**
     *
     * get otp data
     *
     */
    public function getOtpData($mobileNum)
    {
        return $this->db->table('otp_trackings')
                        ->where('mobile_number', $mobileNum)
                        ->where('status', 'initial')
                        ->orderBy('id', 'DESC')
                        ->limit(1)
                        ->get()->getRow();
    }


    /**
     *
     * get otp data
     *
     */
    public function updateOtpData($id, $status)
    {
        return $this->db->table('otp_trackings')
                        ->set('status', $status)
                        ->where('id', $id)
                        ->update();
    }

    /**
     *
     * update member device status
     *
     */
    public function updateMemberDeviceStatus($memberId, $device, $loggedIn, $online)
    {
        return $this->db->table('member_devices')
                        ->set('is_logged_in', $loggedIn)
                        ->set('is_online', $online)
                        ->set('updated_at', date('Y-m-d H:i:s'))
                        ->where('member_id', $memberId)
                        ->where('unique_device_id', $device)
                        ->update();
    }
    
    
   
 
     
}
