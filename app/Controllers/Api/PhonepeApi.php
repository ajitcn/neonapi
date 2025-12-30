<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;
use App\Models\Api\PaymentModel;
use App\Models\Api\PhonepeModel;
use App\Models\Api\MemberModel;
use App\Models\Api\ApiRequestModel;


class PhonepeApi extends ResourceController
{
     
    protected $modelName = 'App\Models\Api\PhonepeModel';
    protected $payment;
    protected $phonepe;
    protected $member;
    protected $apiReq; 
    protected $apiSandUrl;

    public function __construct()
    {
        $this->payment = new PaymentModel;
        $this->phonepe = new PhonepeModel;
        $this->member = new MemberModel;
        $this->apiReq = new ApiRequestModel;
        $this->apiSandUrl =
            env('CI_ENVIRONMENT') === 'development'
                ? 'https://api-preprod.phonepe.com/apis/pg-sandbox'
                : 'https://api.phonepe.com/apis/hermes';
        
    }


    /**
     *
     * access token
     *
     */
    private function getAccessToken()
    {

        $configData = $this->phonepe->getConfigData();

        if (!is_null($configData)) {
            $client = \Config\Services::curlrequest();

            $response = $client->post(
            $this->apiSandUrl . '/v1/oauth/token',
                [

                     'headers' => [
                    'Content-Type' => 'application/x-www-form-urlencoded',
                    ],
                    'form_params' => [
                        'client_id'     => $configData->merchant_id,
                        'client_secret' => $configData->secret_code,
                        'grant_type'    => 'client_credentials',
                        'client_version' =>1
                    ], 
                   'http_errors' => false
                ]
            );

            $data = json_decode($response->getBody(), true); 
            return $data['access_token'] ?? null;
        }else{
            return   null;
        }
    }
    
 

    /**
     *
     * @return ResponseInterface
     * 
     */
    public function create()
    {
        
        $token = $this->getAccessToken();
        if (!$token) return $this->fail('Token error', 401);
        // $deviceID = $this->request->getHeaderLine('X-Member-Device');
        // $memberData = $this->apiReq->getMemberData($deviceID);

        //member data
        $memberId = (int)$this->request->getPost('id');
        $memberData = $this->member->find($memberId);

        $coupon = $this->request->getPost('coupon_code');
        $couponData = $this->apiReq->couponByCode($coupon);

        $packageId = (int)$this->request->getPost('package_id');
        $packageData = $this->apiReq->packageById($packageId);

        if (!$memberData) {
            //error
            return $this->fail('Member data not found!');
        }
        if (!$packageData) {
            //error
            return $this->fail('Invalid package data not found!');
        }

        //calculate amount
        $mrp = (float)$packageData->package_mrp;
        $amount = $mrp;
        if ($couponData) {
             $amount = $mrp - ($mrp* (float)$couponData->discount)/100;
        }

        $orderId = uniqid(rand(100,999));
        $amount = round($amount);
        $payload = [ 
            'merchantOrderId' => $orderId,
            'amount' =>  $amount,  
            
           // 'callbackUrl' => base_url('api/v1/phonepe/callback'), 
            'paymentFlow' => [
                "type"    => "PG_CHECKOUT",
                "message" => "Payment request",
                "merchantUrls" => [
                    "redirectUrl" => base_url('api/v1/phonepe/callback')
                ]
            ]
        ]; 

        $pgUrl   = 'https://api-preprod.phonepe.com/apis/pg-sandbox';
        $client = \Config\Services::curlrequest();
        $res = $client->post($pgUrl . '/checkout/v2/pay', [
            'headers' => [
                'Authorization' => 'O-Bearer ' . $token,
                'Content-Type'  => 'application/json',
            ],
            'json' => $payload,
            'http_errors' => false
        ]);

        
        $result = json_decode($res->getBody(), true);
        $configData = $this->phonepe->getConfigData();
        //save data 
        $paymentData['member_id'] = $memberData->id;
        $paymentData['gateway_id'] = $configData->id;
        $paymentData['order_id'] = $orderId; 
        $paymentData['gateway_order_id'] = $result['orderId']; 
        $paymentData['amount'] = $amount; 
        $paymentData['currency'] = 'INR'; 
        $paymentData['payment_method'] =  'Online'; 
        $paymentData['transaction_ref'] = $result['redirectUrl']; 
        $paymentData['payment_session_id'] = $token; 
        $paymentData['payment_status'] = $result['state']; 
        $paymentData['transaction_date'] = date('Y-m-d H:i:s');; 
        $paymentData['created_at'] = date('Y-m-d H:i:s'); 
        $paymentData['updated_at'] = date('Y-m-d H:i:s');; 
        $this->payment->savePayment($paymentData); 

        return $this->respond(['status' => true, 'data' => $result]); 

    }

    
    public function callback()
    {
        //phonepe post data
        $data = $this->request->getPost();
        if (empty($data)) {
            $data = $this->request->getGet();
        }

        $orderId = $data['merchantOrderId'] ?? null;
        if (!$orderId) {
            return $this->fail('merchantOrderId missing');
        }

        //Fetch order from DB
        $orderData = $this->payment->getPaymentByOrderId($orderId);
        if (is_null($orderData)) {
            return $this->fail('Order data not found.');
        }

        $statusResponse = $this->status($orderId, 'internal');

        if (!$statusResponse) {
            return $this->fail('Unable to verify payment');
        }

        $state = $statusResponse['state'] ?? 'FAILED';
        $txnId = $statusResponse['transactionId'] ?? null;
        $finalStatus = match ($state) {
            'COMPLETED' => 'SUCCESS',
            'FAILED'    => 'FAILED',
            default     => 'PENDING',
        };

         //Update database
        $this->payment->updatePayment(
            $orderId,
            $finalStatus,
            $txnId,
            $statusResponse
        ); 

        return $this->respond(
            [
                'status' => true, 
                'data' =>[
                    'orderId' => $orderId,
                    'status'  => $finalStatus,
                ]
            ]
        );
    }

    // ==============================
    // CHECK STATUS (OPTIONAL)
    // ==============================
    public function status(string $orderId, $returnType='ext')
    {
        $orderData = $this->payment->getPaymentByOrderId($orderId);
        if (is_null($orderData) && $returnType=='ext') {
            return $this->fail('Order data not found');
        }
        $client = \Config\Services::curlrequest();

        $res = $client->get(
            $this->apiSandUrl . '/checkout/v2/status/' . $orderId,
            [
                'headers' => [
                    'Authorization' => 'O-Bearer ' . $orderData->payment_session_id,
                    'Content-Type'  => 'application/json',
                ],
                'http_errors' => false
            ]
        );

        if ($res->getStatusCode() !== 200) {
            log_message('error', 'PhonePe Status Error: ' . $res->getBody());
            if ( $returnType=='ext') {
                return $this->fail($res->getBody());
            }else{
                return null;
            }
           
        }
        if ( $returnType=='ext') {
            return $this->respond(['status' => true, 'data' => [$res->getBody()]]);
        }else{
           return json_decode($res->getBody(), true);
        }

        
    }
 

 
     
}
