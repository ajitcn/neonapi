<?php 
namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Services;
 

class AppAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {

         
        $header = $request->getHeaderLine('X-Api-Key');
        


        if (!$header || strcasecmp($header, getenv('apiKey')) !==0) {
            // Throw an exception or return response
            return service('response')
                ->setStatusCode(401)
                ->setBody(json_encode(['error' => 'Unauthorized request']))
                ->setContentType('application/json');
        }else{
            return true;
        }

         

        
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Optional post-processing
    }
}
