<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;
use App\Models\Api\MemberModel;

class Member extends ResourceController
{
    protected $modelName = 'App\Models\Api\MemberModel';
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
     * Return the properties of a resource object.
     *
     * @param int|string|null $id
     *
     * @return ResponseInterface
     */
    public function show($id = null)
    {
        $data = $this->model->find($id);
        if ($data) {
            return $this->respond($data);
        } else {
            return $this->failNotFound('Data not found');
        }
    }

    
    /**
     * Create a new resource object, from "posted" parameters.
     *
     * @return ResponseInterface
     */
    public function create()
    {
        $validation = $this->_newMemberFormValidation(null);
        if ($validation===true) {
            $inputData = $this->_newMemberInput();
            $id = $this->model->insert($inputData);
            if ($id) {
                //store device info
                $inputData2 = $this->_newDeviceInput($id);
                $this->member->createNewDeviceInfo($inputData2);
                return $this->respondCreated(['status' => true, 'msg' => 'Member created successfully.']);
            }else{
                return $this->fail('Oops! something went wrong.');
            }
            
            
        }else{
            return $this->failValidationErrors($validation);
        }
    }

    /**
     *
     * member form validation
     * @param int|null $id
     */
    private function _newMemberFormValidation($id)
    {
        $validation = service('validation');
        $validation->setRules([
            'primary_device_id' => [ 'label' => 'Device ID', 'rules' => 'required|is_unique[members.primary_device_id,id,'.$id.']'],
            'device_name' => ['label' => 'Device Name', 'rules' => 'required|max_length[255]'],
            'country' => ['label' => 'Country', 'rules' => 'permit_empty|max_length[50]']
            
        ]);
        if ($validation->run($this->request->getPost())) {
             return true;
        }else{
            return $validation->getErrors();
        }
    }


    /**
     *
     * new member input
     *
     */
    public function _newMemberInput()
    {
        $data  = array();
        $data['primary_device_id'] = trim($this->request->getPost('primary_device_id'));
        $data['country'] = trim($this->request->getPost('country'));
        $data['updated_at'] = date('Y-m-d H:i:s');
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['status'] = 'active';
         

        return $data;
    }


    /**
     *
     * new device input
     *
     */
    public function _newDeviceInput($memberId)
    {
        $data  = array();
        $data['member_id '] = $memberId;
        $data['unique_device_id'] = trim($this->request->getPost('primary_device_id'));
        $data['device_name'] = trim($this->request->getPost('device_name'));
        $data['other_details'] = '';
        $data['updated_at'] = date('Y-m-d H:i:s');
        $data['created_at'] = date('Y-m-d H:i:s');
         
        return $data;
    }
    

    /**
     * Return the editable properties of a resource object.
     *
     * @param int|string|null $id
     *
     * @return ResponseInterface
     */
    public function edit($id = null)
    {
        $data = $this->model->find($id);
        if ($data) {
            return $this->respond(['status' => true, 'data' => ['data' => $data]]);
        } else {
            return $this->failNotFound('Data not found');
        }
    }

    /**
     * Add or update a model resource, from "posted" properties.
     *
     * @param int|string|null $id
     *
     * @return ResponseInterface
     */
    public function update($id = null)
    {
        $data = $this->request->getJSON(true);
        // print_r($data);
        // die();
        $validation = $this->_updateMemberFormValidation($id, $data);
        if ($validation===true) {
            $inputData = $this->_updateMemberInput($data);
            $status = $this->model->update($id, $inputData);
            if ($status) {
                return $this->respondUpdated(['status' => true, 'msg'=> 'Member updated successfully.']);
            }else{
                return $this->fail('Oops! something went wrong.');
            }
        }else{
            return $this->failValidationErrors($validation);
        }
         
    }

    private function _updateMemberFormValidation($id, $data)
    {
        $validation = service('validation');
         
        $validation->setRules([
            'member_name' => [ 'label' => 'Member Name', 'rules' => 'required|max_length[100]'],
            'mobile_number' => [ 
                'label' => 'Mobile Number', 
                'rules' => 'required|exact_length[10]|is_unique[members.mobile_number,id,'.$id.']', 
                'errors' => [
                    'is_unique' => 'The {field} is already exist.'
                ],
            ],
            'member_email' => [ 
                'label' => 'Email Id', 
                'rules' => 'permit_empty|max_length[100]|is_unique[members.member_email,id,'.$id.']', 
                'errors' => [
                    'is_unique' => 'The {field} is already exist.'
                ],
            ], 
            'country' => ['label' => 'Country', 'rules' => 'required|max_length[50]']
            
        ]);

        if ($validation->run($data)) {
             //validation success
             return true;
        }else{
            //validation failed
            return $validation->getErrors();
        }
    }


    /**
     *
     * new device input
     *
     */
    public function _updateMemberInput($dataVar)
    {
        $data = array();
        $data['member_name'] = trim($dataVar['member_name']);
        $data['mobile_number'] = trim($dataVar['mobile_number']);
        $data['member_email'] = trim($dataVar['member_email']);
        $data['country'] = trim($dataVar['country']);
        $data['updated_at'] = date('Y-m-d H:i:s');
         
        return $data;
    }



    /**
     * Delete the designated resource object from the model.
     *
     * @param int|string|null $id
     *
     * @return ResponseInterface
     */
    public function delete($id = null)
    {
        //
    }
}
