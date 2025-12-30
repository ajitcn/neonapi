<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;
use App\Models\Api\PaymentModel;
use App\Models\Api\PaypalModel;
use App\Models\Api\MemberModel;
use App\Models\Api\ApiRequestModel; 


class PaypalApi extends ResourceController
{
     
    protected $modelName = 'App\Models\Api\PaypalModel';
    protected $payment;
    protected $paypal;
    protected $member;
    protected $apiReq; 
    protected $apiSandUrl;

    public function __construct()
    {
        $this->payment = new PaymentModel;
        $this->paypal = new PaypalModel;
        $this->member = new MemberModel;
        $this->apiReq = new ApiRequestModel;
        // $this->apiSandUrl =
        //     env('CI_ENVIRONMENT') === 'development'
        //         ? 'https://api-m.sandbox.paypal.com'
        //         : 'https://api-m.paypal.com';
                 $this->apiSandUrl =
            env('CI_ENVIRONMENT') === 'development'
                ? 'https://api-m.paypal.com'
                : 'https://api-m.paypal.com';
        
    }

   /**
     * STEP 1: Get Access Token
     */
    private function getAccessToken()
    {
        $configData = $this->paypal->getConfigData();
        
        
        if (!is_null($configData)) { 

            $client = \Config\Services::curlrequest();
            $response = $client->post(
            $this->apiSandUrl . '/v1/oauth2/token',
            [
                'headers' => [
                     'Accept' => 'application/json',
                     'Accept-Language' => 'en_US',
                     'Content-Type' => 'application/x-www-form-urlencoded',
                ],
                'auth' => [$configData->merchant_id, $configData->secret_code],
                'form_params' => [
                    'grant_type' => 'client_credentials'
                ],
                'http_errors' => false
            ]
        );

        $data = json_decode($response->getBody(), true);
        
        return $data['access_token'] ?? null;
        }else{
            return null;
        }

        
    }



     
    /**
     * STEP 2: Create Order
     */
    public function create()
    {
        $token = $this->getAccessToken();
        if (!$token) {
            return $this->response->setJSON(['error' => 'Unable to get access token']);
        }

        $client = \Config\Services::curlrequest();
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
            "intent" => "CAPTURE",
            "purchase_units" => [
                [
                    "amount" => [
                        "currency_code" => "USD",
                        "value" => $amount
                    ]
                ]
            ],
            "application_context" => [
                "return_url" => base_url('paypal/success'),
                "cancel_url" => base_url('paypal/cancel')
            ]
        ];

        $response = $client->post(
            $this->apiSandUrl . '/v2/checkout/orders',
            [
                'headers' => [
                    'Content-Type'  => 'application/json',
                    'Authorization' => "Bearer $token"
                ],
                'json' => $orderData,
                'http_errors' => false
            ]
        );

        $result = json_decode($response->getBody(), true);

        // Redirect user to PayPal approval page
        foreach ($result['links'] as $link) {
            if ($link['rel'] === 'approve') {
               // return redirect()->to($link['href']);
            }
        }

        return $this->respond($result);
    }

    // STEP 2: Capture Payment
    public function success()
    {
        $orderId = $this->request->getGet('token');

        $token = $this->getAccessToken();
        $client = \Config\Services::curlrequest();

        $response = $client->post($this->baseUrl . "/v2/checkout/orders/$orderId/capture", [
            'headers' => [
                'Authorization' => "Bearer $token",
                'Content-Type'  => 'application/json'
            ]
        ]);

        $data = json_decode($response->getBody(), true);

        // TODO: Save payment in database

        return $this->respond([
            'success' => true,
            'message' => 'Payment successful',
            'data' => $data
        ]);
    }

    public function cancel()
    {
        return $this->respond([
            'success' => false,
            'message' => 'Payment cancelled'
        ]);
    }


    
 
 

    

     

     
}
