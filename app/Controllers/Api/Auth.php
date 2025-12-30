<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;
use App\Models\Api\AuthModel;
use App\Models\Api\MemberModel;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Auth extends ResourceController
{
    protected $modelName = 'App\Models\Api\AuthModel';
    protected $member;

    public function __construct()
    {
        $this->member = new MemberModel;
    }
    /**
     * Return an array of resource objects, themselves in array format.
     *
     * @return ResponseInterface
     */
    public function index()
    {
        return $this->respond(['Action not allowed!']);
    }
 

    /**
     *
     * member verification
     *
     */
    
    public function memberVerification()
    {
         
         $validation = $this->_authFormValidation();
         if ($validation === true) {
            $mobileNum = trim($this->request->getPost('mobile_number'));
            $memberData = $this->member->where('mobile_number', $mobileNum)->first();
            if ($memberData) {
                if (strcasecmp($memberData->status, 'active')===0) {
                    $otp = rand(1000, 9999);

                    //input data
                    $inputData = $this->_otpInput($mobileNum, $otp);
                    $this->member->saveMemberOTP($inputData);

                    //sed otp
                    $client = \Config\Services::curlrequest();

                    // $response = $client->get(
                    //     'https://api.authkey.io/request',
                    //     [
                    //         'query' => [
                    //             'authkey'     => '4b845e6c301798fe',
                    //             'mobile'      => '8285761246',
                    //             'country_code'=> '91',
                    //             'sid'         => '17329',
                    //             'otp'         => $otp,
                    //             'templateid'  => null
                    //         ],
                    //         'http_errors' => false
                    //     ]
                    // );

                    // $result = json_decode($response->getBody(), true);

                    // if (!empty($result['type']) && $result['type'] === 'success') {
                    //     return $this->response->setJSON([
                    //         'success' => true,
                    //         'message' => 'OTP sent successfully'
                    //     ]);
                    // }



                    //api to send otp
                   return  $this->respondCreated(['status' => true , 'data'=> ['otp' => $otp]]);
                     
                }else{
                    //inactive member
                    return $this->fail('This member is inactive!');
                }
            }else{
                return $this->fail('Member does not exist with this number.');
            }

             
         }else{
            //validation error
            return $this->failValidationErrors($validation);
         }
    }

    /**
     *
     * member form validation
     * @param int|null $id
     */
    private function _authFormValidation()
    {
        $validation = service('validation');
        $validation->setRules([
            'mobile_number' => [ 'label' => 'Device ID', 'rules' => 'required|exact_length[10]'],
            
        ]);
        if ($validation->run($this->request->getPost())) {
             return true;
        }else{
            return $validation->getErrors();
        }
    }

    private function _otpInput($mobileNum, $otp)
    {
        $data = array();
        $data['mobile_number'] = $mobileNum;
        $data['otp_code'] = $otp;
        $data['otp_type'] = 1;//for auth
        $data['status'] = 'initial';
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        return $data;
    }



    /**
     *
     * otp verification
     *
     */
    
    public function otpVerification()
    {
         $validation = $this->_otpFormValidation();
         if ($validation === true) {
            $headers = $this->request->getHeaders();

            $deviceID = $this->request->getHeaderLine('X-Member-Device');
            $mobileNum = trim($this->request->getPost('mobile_number'));
            $otp = (int)$this->request->getPost('otp');
            $otpData = $this->member->getOtpData($mobileNum);
            if ($otpData) {

                 $new_time = strtotime('+5 minutes', strtotime($otpData->created_at));
                
                if ($new_time< strtotime(date('Y-m-d H:i:s'))) {
                     return $this->fail('OTP has been expired!');
                }

                if ((int)$otpData->otp_code !== $otp) {
                      return $this->fail('Invalid Otp');
                }

                //get member data
                $memberData = $this->member->where('mobile_number', $mobileNum)->first();
                //update member devices status
                $this->member->updateMemberDeviceStatus($memberData->id, $deviceID, 1,1);

                //update otp data
                $otpData = $this->member->updateOtpData($otpData->id, 'verified');

                //success
                $key = env('jwtKey');
                $payload = [
                    'iss' => 'neon', // Issuer
                    'sub' => $memberData->id, // Subject
                    'iat' => time(), // Issued at
                    'exp' => time() + (86400*30), // Expiration
                ];

                $jwt = JWT::encode($payload, $key, 'HS256');

                return $this->respond(['status' => true , 'data' => ['token' => $jwt]]);
                
            }else{
                return $this->fail('Data not found.');
            }

             
         }else{
            //validation error
            return $this->failValidationErrors($validation);
         }
    }

    /**
     *
     * member form validation
     * @param int|null $id
     */
    private function _otpFormValidation()
    {
        $validation = service('validation');
        $validation->setRules([
            'mobile_number' => [ 'label' => 'Device ID', 'rules' => 'required|exact_length[10]'],
            'otp' => [ 'label' => 'OTP', 'rules' => 'required|exact_length[4]'],
            
        ]);
        if ($validation->run($this->request->getPost())) {
             return true;
        }else{
            return $validation->getErrors();
        }
    }

 

     
}
