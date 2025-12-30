<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;
use App\Models\Api\PaymentModel;
use App\Models\Api\CashfreeModel;
use App\Models\Api\MemberModel;
use App\Models\Api\ApiRequestModel; 


class CashfreeApi extends ResourceController
{
     
    protected $modelName = 'App\Models\Api\CashfreeModel';
    protected $payment;
    protected $cashfree;
    protected $member;
    protected $apiReq;
    protected $apiSandUrl;

    public function __construct()
    {
        $this->payment = new PaymentModel;
        $this->cashfree = new CashfreeModel;
        $this->member = new MemberModel;
        $this->apiReq = new ApiRequestModel;
        $this->apiSandUrl =
            env('CI_ENVIRONMENT') === 'development'
                ? 'https://sandbox.cashfree.com/pg'
                : '';
        
    }

 

    private function headers()
    { 
        $configData = $this->cashfree->getConfigData();
        if (!is_null($configData)) {
            return [
                'Content-Type' => 'application/json',
                'x-client-id' => $configData->merchant_id,
                'x-client-secret' => $configData->secret_code,
                'x-api-version' => '2023-08-01'
            ];

        }else{
            return null;
        }
            
            
    }

    

    /**
     *
     * @return ResponseInterface
     * 
     */
    public function create()
    {
        //api config data
        $configData = $this->cashfree->getConfigData();
        if (!is_null($configData)) {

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

            $amount = round($amount);
              
             
            $orderData = [
                "order_id" => uniqid(rand(100,999)),
                "order_currency" => "INR",
                "order_amount" => $amount,
                "customer_details" => [
                    'customer_id' => $memberData->id,
                    "customer_name" => $memberData->member_name,
                    "customer_email" => $memberData->member_email,
                    "customer_phone" => $memberData->mobile_number
                ],
                'order_meta' => [
                    'notify_url' => base_url('api/v1/cashfree/webhook')
                ]
                 
            ];
             
            $client = \Config\Services::curlrequest();
            $response = $client->post($this->apiSandUrl.'/orders', [
                'headers' => $this->headers(),
                'json' => $orderData,
                'http_errors' => false
            ]);

            $result = json_decode($response->getBody(), true);
             

            if (!isset($result['payment_session_id'])) {
                return $this->fail($result['message'] ?? 'Cashfree error');
            }

            $paymentData['member_id'] = $memberData->id;
            $paymentData['gateway_id'] = $configData->id;
            $paymentData['order_id'] = $result['order_id']; 
            $paymentData['amount'] = $result['order_id']; 
            $paymentData['currency'] = 'INR'; 
            $paymentData['payment_method'] = !is_null($result['order_meta']['payment_methods'])??''; 
            $paymentData['transaction_ref'] = $result['cf_order_id']; 
            $paymentData['payment_session_id'] = $result['payment_session_id']; 
            $paymentData['payment_status'] = $result['order_status']; 
            $paymentData['transaction_date'] = date('Y-m-d H:i:s');; 
            $paymentData['created_at'] = date('Y-m-d H:i:s'); 
            $paymentData['updated_at'] = date('Y-m-d H:i:s');; 
            $this->payment->savePayment($paymentData);

            return $this->respond(
                [
                    'status' => true, 
                    'data' => [
                        'order_id' => $result['order_id'],
                        'payment_session_id' => $result['payment_session_id'],
                        'payment_status' => $result['order_status']
                    ]
                ]
            );
            
        }else{
            return $this->fail('Config data not found!');
        } 

    }

    /**
     * VERIFY PAYMENT
     */
    public function verify($orderId)
    {
        $client = \Config\Services::curlrequest();
        $response = $client->get(
            $this->apiSandUrl . "/orders/{$orderId}/payments",
            ['headers' => $this->headers()]
        );

        return $this->respond(
            json_decode($response->getBody(), true)
        );
    }


    //Webhook (Automatic)
    public function webhook()
    {
        $configData = $this->cashfree->getConfigData();

        $payload = $this->request->getBody();
        $signature = $this->request->getHeaderLine('x-cf-signature');
        $cf = new Cashfree();

        $generated = base64_encode(
            hash_hmac('sha256', $payload, $configData->secret_code, true)
        );

        if ($signature !== $generated) {
            return $this->failUnauthorized('Invalid signature');
        }

        $data = json_decode($payload, true);

        if (!empty($data['order']['order_id'])) {
            $this->payment->updatePayment(
                $data['order']['order_id'], 
                $data['order']['order_status'],
                'na',
                'na'
            );
        }

        return $this->respond(['status' => 'ok']);
    }

    

     

     
}
