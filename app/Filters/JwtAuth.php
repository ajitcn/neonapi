<?php 
namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Services;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $header = $request->getHeaderLine('Authorization');

        if (!$header || !preg_match('/Bearer\s(\S+)/', $header, $matches)) {
            // Throw an exception or return response
            return service('response')
                ->setStatusCode(401)
                ->setBody(json_encode(['error' => 'Unauthorized']))
                ->setContentType('application/json');
        }

        $token = $matches[1];
        $key = env('jwtKey'); // Use environment variable

        try {
            $decoded = JWT::decode($token, new Key($key, 'HS256'));
            // Optionally, add user info to request
            $request->user = $decoded;
        } catch (\Exception $e) {
           return service('response')
                ->setStatusCode(401)
                ->setBody(json_encode(['error' => 'Invalid token']))
                ->setContentType('application/json');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Optional post-processing
    }
}
