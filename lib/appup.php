<?php
class APPUP
{
    public static function sib_mail($dest_email, $dest_name, $subject, $mailContent)
    {
        $credentials = SendinBlue\Client\Configuration::getDefaultConfiguration()->setApiKey('api-key', SIB_API);
        $apiInstance = new SendinBlue\Client\Api\TransactionalEmailsApi(new GuzzleHttp\Client(), $credentials);

        $sendSmtpEmail = new \SendinBlue\Client\Model\SendSmtpEmail([
            'sender'    => ['name'  => FROM_NAME, 'email' => REPLY_MAIL],
            'replyTo'   => ['name'  => FROM_NAME, 'email' => REPLY_MAIL],

            'to' => [
                [
                    'name'  => $dest_name,
                    'email' => $dest_email
                ]
            ],
            'subject' => $subject,
            'htmlContent' => $mailContent,
            'params' => [
                'bodyMessage' => 'made just for you!'
            ]
        ]);

        try {
            $result = $apiInstance->sendTransacEmail($sendSmtpEmail);

            return true;
        } catch (Exception $e) {
            throw new Exception($e->getMessage, 40505);
        }
    }


    public static function addToBrevoList($id, $email)
    {
        $config = SendinBlue\Client\Configuration::getDefaultConfiguration()->setApiKey('api-key', SIB_API);

        $apiInstance = new SendinBlue\Client\Api\ContactsApi(
            new GuzzleHttp\Client(),
            $config
        );

        $createContact = new \SendinBlue\Client\Model\CreateContact(); // Values to create a contact
        $createContact['email'] = $email;
        $createContact['listIds'] = [$id];

        try {
            $result = $apiInstance->createContact($createContact);
            print_r($result);
        } catch (Exception $e) {
            print_r($e);
            echo 'Exception when calling ContactsApi->createContact: ', $e->getMessage(), PHP_EOL;
        }
    }


    public static function writeLog($message)
    {
        // Dossier de logs
        $log_dir = "/home/albertsav.com/appup_test_logs";

        // S'assure que le dossier existe
        if (!is_dir($log_dir)) {
            mkdir($log_dir, 0775, true);
        }

        // Nom du fichier basé sur la date
        $log_file = $log_dir . "/logs_" . date("Y-m-d") . ".txt";

        // Format du message avec timestamp
        $log_message = "[" . date("Y-m-d H:i:s") . "] " . $message . "\n";

        // Écriture dans le fichier
        file_put_contents($log_file, $log_message, FILE_APPEND | LOCK_EX);
    }


    public static function convertObjectToArray($data)
    {
        if (is_object($data)) {
            $data = get_object_vars($data);
        }

        if (is_array($data)) {
            return array_map(__FUNCTION__, $data);
        }

        return $data;
    }


    static function getFullDate($full_date, $with_time = true, $lang = 'fr')
    {

        switch ($lang) {
            case 'fr':
                $month = [
                    1 => 'Janvier',
                    2 => 'Février',
                    3 => 'Mars',
                    4 => 'Avril',
                    5 => 'Mai',
                    6 => 'Juin',
                    7 => 'Juillet',
                    8 => 'Août',
                    9 => 'Septembre',
                    10 => 'Octobre',
                    11 => 'Novembre',
                    12 => 'Décembre'
                ];

                $at_word = 'à';
                break;

            default:
                $month = [
                    1 => 'January',
                    2 => 'February',
                    3 => 'March',
                    4 => 'April',
                    5 => 'May',
                    6 => 'June',
                    7 => 'July',
                    8 => 'August',
                    9 => 'September',
                    10 => 'October',
                    11 => 'November',
                    12 => 'December'
                ];

                $at_word = 'at';
                break;
        }

        $time = ($with_time) ? ' ' . $at_word . ' ' . date('H:i', strtotime($full_date)) : '';

        $final_date = date('d', strtotime($full_date)) . ' ' . $month[date('n', strtotime($full_date))] . ' ' . date('Y', strtotime($full_date)) . $time;

        return $final_date;
    }

    public static function slug($text)
    {
        // replace non letter or digits by -
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);

        // transliterate
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);

        // remove unwanted characters
        $text = preg_replace('~[^-\w]+~', '', $text);

        // trim
        $text = trim($text, '-');

        // remove duplicate -
        $text = preg_replace('~-+~', '-', $text);

        // lowercase
        $text = strtolower($text);

        if (empty($text)) {
            return 'n-a';
        }

        return $text;
    }

    public static function generateUUIDSafe()
    {
        // Generate 16 bytes (128 bits) of random data or use the data passed into the function.
        $data = $data ?? random_bytes(16);
        assert(strlen($data) == 16);

        // Set version to 0100
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        // Set bits 6-7 to 10
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);

        // Output the 36 character UUID.
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    public static function beds24Curl($endpoint, $params, $query_type = 'GET')
    {
        $api_url = 'https://www.beds24.com/api/json/';

        //Beds24 Connexion
        $curl = curl_init($api_url . $endpoint);
        curl_setopt($curl, CURLOPT_HEADER, 1);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $query_type);

        if (!empty($params)) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($params));
        }

        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        $resp = curl_exec($curl);

        $resp = trim(str_replace("HTTP/1.1 100 Continue", "", $resp));

        list($headers, $content) = preg_split("/\n\s*?\n/m", $resp, 2);

        return json_decode(trim($content), true);
    }

    public static function shCurl($endpoint, $head, $params = null, $query_type = 'GET')
    {
        $api_url = 'https://albert.superhote.com/';

        //Superhote Connexion
        $curl = curl_init($api_url . $endpoint);
        curl_setopt($curl, CURLOPT_HEADER, 1);
        curl_setopt($curl, CURLOPT_HTTPHEADER, [$head]);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $query_type);

        if (!empty($params)) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($params));
        }

        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        $resp = curl_exec($curl);

        $resp = trim(str_replace("HTTP/1.1 100 Continue", "", $resp));

        list($headers, $content) = preg_split("/\n\s*?\n/m", $resp, 2);

        return json_decode(trim($content), true);
    }

    public static function SHLogin($auth)
    {
        //Make our first call to get the Bearer token
        $get_tmp_token = APPUP::shCurl('token', $auth);

        $bearer_token = $get_tmp_token['token'];

        //Create bearer token that will be used for each calls
        return 'Authorization:Bearer ' . $bearer_token;
    }


    public static function beds24Call($endpoint, $auth_token, $params = null)
    {
        ini_set('max_execution_time', 900);

        $url = 'https://api.beds24.com/v2/' . $endpoint;

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_HEADER, true); // Include the headers in the output
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'accept: application/json',
            'token: ' . $auth_token
        ));

        if (!empty($params)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params)); // Include the headers in the output
        }

        $response = curl_exec($ch);

        if (curl_errno($ch)) {
            throw new Exception('Error:' . curl_error($ch), 30044);
        } else {

            // Separate the headers and the body
            $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $headers = substr($response, 0, $headerSize);
            $body = substr($response, $headerSize);

            // Close cURL session
            curl_close($ch);

            // Parse headers to find the x-five-min-limit-remaining value
            $headersArray = explode("\r\n", $headers);
            $limitRemaining = null;
            $time_to_wait = null;
            foreach ($headersArray as $header) {
                if (stripos($header, 'x-five-min-limit-remaining:') !== false) {
                    list(, $limitRemaining) = explode(':', $header);
                    $limitRemaining = trim($limitRemaining);
                    break;
                }
            }

            foreach ($headersArray as $header) {
                if (stripos($header, 'x-five-min-limit-resets-in:') !== false) {
                    list(, $time_to_wait) = explode(':', $header);
                    $time_to_wait = trim($time_to_wait);
                    break;
                }
            }

            if ($limitRemaining <= 6) {
                sleep((int) $time_to_wait + 5);
            }

            return json_decode($body);
        }

        curl_close($ch);
    }

    public static function beds24Message($auth_token, $params)
    {
        $url = 'https://api.beds24.com/v2/bookings/messages';

        $ch = curl_init($url);

        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true); // Include the headers in the output
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'accept: application/json',
            'token: ' . $auth_token,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));

        // Execute the request
        $response = curl_exec($ch);

        // Check for errors
        if (curl_errno($ch)) {
            throw new Exception(curl_error($ch), 400001);
        } else {

            // Separate the headers and the body
            $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $headers = substr($response, 0, $headerSize);
            $body = substr($response, $headerSize);

            // Close cURL session
            curl_close($ch);

            // Parse headers to find the x-five-min-limit-remaining value
            $headersArray = explode("\r\n", $headers);
            $limitRemaining = null;
            $time_to_wait = null;
            foreach ($headersArray as $header) {
                if (stripos($header, 'x-five-min-limit-remaining:') !== false) {
                    list(, $limitRemaining) = explode(':', $header);
                    $limitRemaining = trim($limitRemaining);
                    break;
                }
            }

            foreach ($headersArray as $header) {
                if (stripos($header, 'x-five-min-limit-resets-in:') !== false) {
                    list(, $time_to_wait) = explode(':', $header);
                    $time_to_wait = trim($time_to_wait);
                    break;
                }
            }

            if ((float) $limitRemaining <= 6) {
                sleep((int) $time_to_wait + 5);
            } else {
                sleep(2);
            }

            $response = json_decode($body);

            return $response;
        }
    }
}
