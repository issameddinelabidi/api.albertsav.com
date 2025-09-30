<?php
class Configuration implements \JsonSerializable
{
    use \Nx\RestAPI\Traits\Configuration {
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
     * @access_level: 100
     **/
    protected static function _nx_sqlForDelete(&$id, array $acl_condition = array())
    {
        return self::__nx_sqlForDelete($id, $acl_condition);
    }

    /**
     * @access_level: 100
     **/
    protected static function _nx_sqlForUpdate($id, array  &$params, array $acl_condition = array())
    {
        return self::__nx_sqlForUpdate($id, $params, $acl_condition);
    }


    /**
     * @access_level: 0
     **/
    protected static function _nx_sqlForGet(&$id, array $params = array(), array $acl_condition = array())
    {
        return self::__nx_sqlForGet($id, $params, $acl_condition);
    }

    protected function _nx_hide(array $vars)
    {

        global $__LANG__;

        switch ($__LANG__) {
            case 'fr':
                $vars['banner'] = $this->banner_fr;
                break;

            case 'es':
                $vars['banner'] = $this->banner_es;
                break;
            default:
                $vars['banner'] = $this->banner_en;
                break;
        }

        return $vars;
    }
    /**
     * Send contact form
     * @access_level: 0
     * @param string $token Content of the form
     * @param string $type Type of contact form
     * @return bool Bought or not
     **/
    public function contact($token, $type)
    {

        $token = JWT::decode($token, JWT_KEY);

        switch ($type) {
            case 'contact':
                $mailContent = '
                <p>Nom : ' . $token->name . '<p>
                <p>Email : ' . $token->email . '<p>
                <p>Tél. : ' . $token->phone . '<p>
                <p>Message :<br>
                ' . nl2br(htmlspecialchars($token->message)) . '</p>
                <p>Adresse IP : ' . $token->ip_address . '</p>
                <p>Date d\'envoi : ' . date('d/m/Y H:i') . '</p>
                ';
                break;

            case 'call':
                $mailContent = '<p>N° de tel : ' . $token->phone . '<p>
                <p>Adresse IP : ' . $token->ip_address . '</p>
                <p>Date d\'envoi : ' . date('d/m/Y H:i') . '</p>
                ';
                break;

            default:
                return false;
                break;
        }

        try {
            APPUP::sib_mail(CONTACT_MAIL, CONTACT_MAIL, 'Nouvelle demande de contact', $mailContent);
        } catch (Exception $e) {
            throw new Exception($e->getMessage(), 40600);
        }



        return true;
    }

    /**
     * Get Stripe Invoices
     * @access_level: 100
     * @return bool Bought or not
     **/
    public function getStripeInvoices()
    {
        die('coucou');

        $token = JWT::decode($token, JWT_KEY);

        switch ($type) {
            case 'contact':
                $mailContent = '
                <p>Nom : ' . $token->name . '<p>
                <p>Email : ' . $token->email . '<p>
                <p>Tél. : ' . $token->phone . '<p>
                <p>Message :<br>
                ' . nl2br(htmlspecialchars($token->message)) . '</p>
                <p>Adresse IP : ' . $token->ip_address . '</p>
                <p>Date d\'envoi : ' . date('d/m/Y H:i') . '</p>
                ';
                break;

            case 'call':
                $mailContent = '<p>N° de tel : ' . $token->phone . '<p>
                <p>Adresse IP : ' . $token->ip_address . '</p>
                <p>Date d\'envoi : ' . date('d/m/Y H:i') . '</p>
                ';
                break;

            default:
                return false;
                break;
        }

        try {
            APPUP::sib_mail(CONTACT_MAIL, CONTACT_MAIL, 'Nouvelle demande de contact', $mailContent);
        } catch (Exception $e) {
            throw new Exception($e->getMessage(), 40600);
        }



        return true;
    }
}
