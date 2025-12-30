<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;
use App\Models\Api\MemberModel;
use App\Models\Api\MediaModel;
use App\Models\Api\ApiRequestModel;
 
/*all GET requests only*/
class ApiRequest extends ResourceController
{ 
    protected $member;
    protected $media;
    protected $apiReq;

    public function __construct()
    {
        $this->member = new MemberModel;
        $this->media = new MediaModel;
        $this->apiReq = new ApiRequestModel;
    }


    
    public function index()
    {
        return $this->respond(['Action not allowed!']);
    }

    /**
     *
     * initial app data
     *
     */
    public function initialAppData()
    {

        //banner data
        $mediaSliders = $this->apiReq->getMediaSliders();
        $mediaSlidersResp = $this->_setMediaSliderDataSet($mediaSliders);

        //media data
        $mediaData = $this->apiReq->getMediaData('Regular', 0);
        $shortsMediaData = $this->apiReq->getMediaData('Regular', 1);
        $rentMediaData = $this->apiReq->getMediaData('Rent', 0);
        $upcomingMediaData = $this->apiReq->getMediaData('Upcoming', 0);

        //member Data
        $deviceID = $this->request->getHeaderLine('X-Member-Device');
        $memberData = $this->apiReq->getMemberData($deviceID);

        //gateway
        $paymentGateways = $this->apiReq->getPaymentGateways();

        //promo codes
        $promoCodes = $this->apiReq->getPromoCodes();

        $responseData = [

            'home' =>  $mediaSlidersResp,
            'media' =>  $mediaData,
            'shorts' =>  $shortsMediaData,
            'rent' =>  $rentMediaData,
            'upcoming' =>  $upcomingMediaData,
            'member' =>  $memberData,
            'paymentGateway' =>  $paymentGateways,
            'promoCode' =>  $promoCodes,

        ];

        //$responseData = $this->_setResponseData();

        return $this->respond(['screens' => $responseData]);
    }


    private function _setResponseData(){
        //banner data
        // $mediaSliders = $this->apiReq->getMediaSliders();
        // $lastItem = '';
        // $rowType = '';
        // $layoutType = '';
        
        // $contentData = array();
        // $responseDataSet = array();
        
        // foreach ($mediaSliders as $ms) {
        //     if (strcasecmp($lastItem, $ms->section)!==0) {

        //         if (!empty($lastItem)) {
        //             array_push($responseDataSet, 
        //                         [
        //                             "name" => $lastItem, 
        //                             "rowType" => $rowType,
        //                             "layoutType" => $layoutType,
        //                             "content" =>[
        //                                 "movieContentDetailsList" => $contentData
        //                             ]
        //                         ]
        //                     );
        //         }
        //          $lastItem = $ms->section;
        //          $rowType = $ms->row_content_type;
        //          $layoutType = $ms->layout_type;
                 
        //          $contentData = array();
        //     }

        //     unset($ms->section);
        //     unset($ms->row_content_type);
        //     unset($ms->layout_type);
        //     array_push($contentData, (array)$ms);    
        // }

        // if (sizeof($mediaSliders)>0) {
        //      array_push($responseDataSet, 
        //                         [
        //                             "name" => $lastItem, 
        //                             "rowType" => $rowType,
        //                             "layoutType" => $layoutType,
        //                             "content" =>[
        //                                 "movieContentDetailsList" => $contentData
        //                             ]
        //                         ]
        //                     );
        // }

        // //media data
        // $mediaData = $this->apiReq->getMediaData('Regular', 0);
        // $shortsMediaData = $this->apiReq->getMediaData('Regular', 1);
        // $rentMediaData = $this->apiReq->getMediaData('Rent', 0);
        // $upcomingMediaData = $this->apiReq->getMediaData('Upcoming', 0);

        // //member Data
        // $deviceID = $this->request->getHeaderLine('X-Member-Device');
        // $memberData = $this->apiReq->getMemberData($deviceID);

        // //gateway
        // $paymentGateways = $this->apiReq->getPaymentGateways();

        // //promo codes
        // $promoCodes = $this->apiReq->getPromoCodes();


        // array_push($responseDataSet, ['media' =>  $mediaData]);
        // array_push($responseDataSet, ['shorts' =>  $shortsMediaData]);
        // array_push($responseDataSet, ['rent' =>  $rentMediaData]);
        // array_push($responseDataSet, ['upcoming' =>  $upcomingMediaData]);
        // array_push($responseDataSet, ['member' =>  $memberData]);
        // array_push($responseDataSet, ['paymentGateway' =>  $paymentGateways]);
        // array_push($responseDataSet, ['promoCode' =>  $promoCodes]);
        // return $responseDataSet;

    }


    private function _setMediaSliderDataSet($mediaSliders)
    {
        $lastItem = '';
        $rowType = '';
        $layoutType = '';
        
        $contentData = array();
        $mediaSlidersResp = array();
        
        foreach ($mediaSliders as $ms) {
            if (strcasecmp($lastItem, $ms->section)!==0) {

                if (!empty($lastItem)) {
                    array_push($mediaSlidersResp, 
                                [
                                    "name" => $lastItem, 
                                    "rowType" => $rowType,
                                    "layoutType" => $layoutType,
                                    "content" =>[
                                        "movieContentDetailsList" => $contentData
                                    ]
                                ]
                            );
                }
                 $lastItem = $ms->section;
                 $rowType = $ms->row_content_type;
                 $layoutType = $ms->layout_type;
                 
                 $contentData = array();
            }

            unset($ms->section);
            unset($ms->row_content_type);
            unset($ms->layout_type);
            array_push($contentData, (array)$ms);    
        }

        if (sizeof($mediaSliders)>0) {
             array_push($mediaSlidersResp, 
                                [
                                    "name" => $lastItem, 
                                    "rowType" => $rowType,
                                    "layoutType" => $layoutType,
                                    "content" =>[
                                        "movieContentDetailsList" => $contentData
                                    ]
                                ]
                            );
        }




        return $mediaSlidersResp;
    }
    
 
 

     
}
