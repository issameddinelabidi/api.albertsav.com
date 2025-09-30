<?php
    namespace Nx\RestAPI {

        include('CURLOutputStream.php');

        class RestProxy {

            protected $params;
            protected $url;

            public function __construct($url, Array $params = []) {
                $this->url = $url;
                $this->params = $params + [ 'customHeaders' => function($headers) {}, 'authorize' => function() {}  ];
            }



            public function handle() {
                $ch = curl_init();
                $fp = fopen("curl://output", "w");

                curl_setopt($ch, CURLOPT_FILE, $fp);
                curl_setopt($ch, CURLOPT_HEADER, 1);

                $headers = $this->readHeaders();

                if(is_callable($this->params['customHeaders'])) {
                    $headers = ((array) $this->params['customHeaders']($headers)) + $headers;
                }

                foreach($headers as $k => &$v) {
                    $v = $k .": ".$v;
                }

                curl_setopt($ch, CURLOPT_HTTPHEADER, array_values($headers));
                curl_setopt($ch, CURLOPT_URL, $this->url . str_replace($_SERVER['SCRIPT_NAME'], "", $_SERVER['REQUEST_URI']));

                if(is_callable($this->params['authorize'])) {
                    $auth = $this->params['authorize']();
                    curl_setopt($ch , CURLOPT_USERPWD, $auth['login'].':'.$auth['password']);
                }

                $input = file_get_contents("php://input");

                switch($_SERVER['REQUEST_METHOD']) {
                    case "GET":
                    break;

                    case "POST":
                        curl_setopt($ch,CURLOPT_POST, 1);

                        if(!empty($_FILES)) {
                            foreach($_FILES as $k => $f) {
                                $_POST[$k] = new CurlFile($f['tmp_name'], $f['type'], $f['name']);
                            }
                            curl_setopt($ch,CURLOPT_POSTFIELDS, $_POST);
                        }
                        else {
                            curl_setopt($ch,CURLOPT_POSTFIELDS, empty($input) ? $_POST : $input);
                        }
                    break;

                    case "PUT":
                        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: '. $_SERVER['CONTENT_TYPE']]);
                        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
                        curl_setopt($ch,CURLOPT_POSTFIELDS, $input);
                    break;

                    case "DELETE":
                    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");
                    break;

                    case "PATCH":
                        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PATCH");
                        curl_setopt($ch,CURLOPT_POSTFIELDS, $input);
                    break;
                }

                curl_exec($ch);
                curl_close($ch);
                fclose($fp);

                foreach($_FILES as $k => $f) {
                    unlink($f['tmp_name']);
                }

            }



            protected function readHeaders() {
                $headers = [];
                foreach($_SERVER as $key => $value) {
                    switch($key) {
                        case "HTTP_HOST":
                        case "HTTP_CONNECTION":
                        case "HTTP_CACHE_CONTROL":
                        case "HTTP_ORIGIN":
                        case "HTTP_USER_AGENT":
                        break;

                        default:
                            if(substr($key, 0, 5) == 'HTTP_') {
                                $headers[str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($key, 5)))))] = $value;
                            }
                        break;

                    }
                }

                return $headers;
            }

        }

    }
?>