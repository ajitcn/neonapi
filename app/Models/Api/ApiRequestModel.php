<?php

namespace App\Models\Api;

use CodeIgniter\Model;

class ApiRequestModel extends Model
{


	/**
	 *
	 * media sliders
	 *
	 */
	public function getMediaSliders()
	{
		$result = $this->db->table('home_page_setups as hps')
							->select('hps.section, hps.content_type as row_content_type, hps.layout_type,  media_contents.*')
			                ->join('media_contents', 'media_contents.id=hps.media_content_id')
			                ->where('hps.status', 'active')
			                ->orderBy('section', 'ASC')
			                ->orderBy('position_number', 'ASC')
			                ->get()->getResult();
		return $result;
	}


	/**
	 *
	 * get media data
	 *
	 */
	public function getMediaData($contentType, $verticalVideo)
	{
		 $result = $this->db->table('media_contents')
		 					->where('status', 'active')
		 					->where('vertical_video', $verticalVideo)
		 					->where('content_type', $contentType)
		 					->orderBy('created_at', 'DESC')
		 					->get()->getResult();
		 return $result;
	}



	/**
	 *
	 * get member data
	 *
	 */
	public function getMemberData($primary_device_id)
	{
		 return $this->db->table('members')
		 				->where('primary_device_id', $primary_device_id)
		 				->get()->getRow();
	}


	/**
	 *
	 * get gateways data
	 *
	 */
	public function getPaymentGateways()
	{
		 return $this->db->table('payment_gateways')
		 				->get()->getResult();
	}

	/**
	 *
	 * get promo code data
	 *
	 */
	public function getPromoCodes()
	{
		 return $this->db->table('promo_codes')
		 				->get()->getResult();
	}



	/**
	 *
	 * coupcon data by id
	 *
	 */
	public function couponByCode($code)
	{
		return $this->db->table('promo_codes')
						->where('promo_code_name', $code)
		 				->get()->getRow();
	}

	/**
	 *
	 * package data by id
	 *
	 */
	public function packageById($id)
	{
		return $this->db->table('packages')
						->where('id', $id)
		 				->get()->getRow();
	}
	
	
	
	
     
 
     
}
