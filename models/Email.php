<?php
class Email implements \JsonSerializable
{
    use \Nx\RestAPI\Traits\Email {
        _nx_sqlForList as __nx_sqlForList;
        _nx_sqlForDelete as __nx_sqlForDelete;
        _nx_sqlForUpdate as __nx_sqlForUpdate;
        _nx_sqlForCreate as __nx_sqlForCreate;
        _nx_sqlForGet as __nx_sqlForGet;
    }

    /**
     * @access_level: 0
     **/
    protected static function _nx_sqlForList(array &$params = array())
    {
        return self::__nx_sqlForList($params);
    }

    /**
     * @access_level: 0
     **/
    protected static function _nx_sqlForGet(&$id, array $params = array(), array $acl_condition = array())
    {
        return self::__nx_sqlForGet($id, $params, $acl_condition);
    }

    //protected function _nx_hide(Array $vars) { return $vars; }

    /**
     * Send an email
     * @access_level: 0
     * @param string $token content for current email
     * @return bool Sent or not
     **/
    public function send($token)
    {

        $token = JWT::decode($token, JWT_KEY);

        $to_find_subject = [];

        $to_replace_subject = [];

        $mailContent = $this->content;
        switch ($this->id) {
            case 3:
                $to_find = [
                    '{{email}}',
                    '{{quantity}}'
                ];

                $to_replace = [
                    $token->email,
                    $token->quantity
                ];
                break;

            case 10:
                $to_find = [
                    '{{site_url}}'
                ];

                $to_replace = [
                    SITE_URL
                ];
                break;


            default:
                # code...
                break;
        }

        if (!empty($to_find_subject)) {
            $this->subject  = str_replace($to_find_subject, $to_replace_subject, $this->subject);
        }

        $mailContent  = str_replace($to_find, $to_replace, $mailContent);

        try {
            APPUP::sib_mail($token->email_to, $token->email_to, $this->subject, $mailContent);
        } catch (Exception $e) {
            throw new Exception($e->getMessage(), 40600);
        }

        return true;
    }
}
