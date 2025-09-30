<?php
class User implements \JsonSerializable
{
    use \Nx\RestAPI\Traits\User {
        _nx_sqlForList as __nx_sqlForList;
        _nx_sqlForDelete as __nx_sqlForDelete;
        _nx_sqlForUpdate as __nx_sqlForUpdate;
        _nx_sqlForCreate as __nx_sqlForCreate;
        _nx_sqlForGet as __nx_sqlForGet;
        save as traitSave;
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
     * @access_level: 10
     **/
    protected static function _nx_sqlForUpdate($id, array  &$params, array $acl_condition = array())
    {
        $db = \Nx\DI::get('db');
        $me = \Nx\DI::get('user');

        if ($me->id != $id && $me->access_level < 100) {
            throw new \Exception("Merci de ne toucher qu'à votre profil", 3008);
        }

        $cur = $db->query("SELECT * FROM user WHERE id=$id")->fetch(PDO::FETCH_ASSOC);

        if (empty($cur)) {
            throw new \Exception("User not found", 3007);
        }

        if (isset($params['password'])) {
            $me = \Nx\DI::get('user');

            if ($me->id == $id) {
                if (strlen($params['password']) < 6) {
                    $error_message = 'Password Too Short (min 6 chars).';
                    throw new \Exception($error_message, 3004);
                }

                if (!empty($params['password'])) {
                    $params['password'] = password_hash($params['password'], PASSWORD_BCRYPT);
                }
            }
        }


        if (!empty($params['active_plan'])) {
            //If plan has changed
            if ((int) $params['active_plan'] != (int) $cur['active_plan']) {
                //Send mail

                switch ($params['active_plan']) {
                    case '1':
                        $wanted_email = Email::_nx_getOne(4, [], $db);
                        $brevo_list_id = 40;
                        break;
                    case '2':
                        $wanted_email = Email::_nx_getOne(5, [], $db);
                        $brevo_list_id = 36;
                        break;
                    case '3':
                        $wanted_email = Email::_nx_getOne(6, [], $db);
                        $brevo_list_id = 7;
                        break;
                }

                //Send mail

                if (!empty($wanted_email)) {
                    $mailContent = $wanted_email->content;

                    //Send mail to client
                    $to_find = [
                        '{{site_url}}',
                        '{{username}}'
                    ];

                    $to_replace = [
                        SITE_URL,
                        $cur['username']
                    ];

                    $mailContent  = str_replace($to_find, $to_replace, $mailContent);

                    try {
                        APPUP::sib_mail(
                            $cur['email'],
                            $cur['email'],
                            $wanted_email->subject,
                            $mailContent
                        );
                    } catch (Exception $e) {
                        throw new Exception($e->getMessage(), 40600);
                    }
                }

                //Add mail to good Brevo list
                if (!empty($brevo_list_id)) {
                    APPUP::addToBrevoList($brevo_list_id, $cur['email']);
                }
            }
        }


        return self::__nx_sqlForUpdate($id, $params, $acl_condition);
    }

    /**
     * @access_level: 0
     **/
    protected static function _nx_sqlForCreate(array  &$params)
    {
        $db = \Nx\DI::get('db');

        if (empty($params['username'])) {
            throw new \Exception("Nom d'utilisateur manquant", 3014);
        }

        if (empty($params['password'])) {
            throw new \Exception("Mot de passe manquant", 3015);
        }

        if (empty($params['email'])) {
            throw new \Exception("Email manquant", 3016);
        }

        if (strlen($params['username']) < 3) {
            $error_message = 'Nom d\'utilisateur trop court (min 3 carctère).';
            throw new \Exception($error_message, 3003);
        }

        if (strlen($params['password']) < 6) {
            $error_message = 'Mot de passe trop court (min 6 carctères).';
            throw new \Exception($error_message, 3004);
        }

        if (!filter_var($params['email'], FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Format adresse mail non valide';
            throw new \Exception($error_message, 3005);
        }

        if (!empty($params['password'])) {
            $params['password'] = password_hash($params['password'], PASSWORD_BCRYPT);
        }

        if (empty($params['max_annonces'])) {
            $params['max_annonces'] = 10;
        }

        $params['unique_id'] = APPUP::generateUUIDSafe();

        $params['member_until'] = date('Y-m-d 23:59:59', strtotime("+14 day", strtotime(date('Y-m-d'))));


        //Handle father
        if (!empty($params['father'])) {
            $ref_unique_id = str_rot13($params['father']);


            $find_father = $db->query("SELECT id FROM user WHERE unique_id='$ref_unique_id'")->fetch(PDO::FETCH_ASSOC);
            if (!empty($find_father)) {
                $params['father'] = $find_father['id'];
            } else {
                unset($params['father']);
            }
        }

        return self::__nx_sqlForCreate($params);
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
        $db = \Nx\DI::get('db');
        $me = \Nx\DI::get('user');

        if (!empty($me)) {
            $user_id = $me->id;
        }


        if (empty($me->access_level) || $me->access_level < 100) {
            unset($vars['password']);
        }

        $vars['member_until'] = $vars['member_until'] ?? '2000-01-01 00:00:00';

        $user_to_check = $vars['id'];
        $usr = $db->query("SELECT revolut_payment_method_id FROM user WHERE id='$user_to_check'")->fetch(PDO::FETCH_ASSOC);

        $vars['active_subscription'] = ($vars['member_until'] > date('Y-m-d') && !empty($usr['revolut_payment_method_id'])) ? true : false;

        $vars['amount_payed'] = 0;
        if (!empty($user_id)) {
            if (!empty($vars['promo_code']) && !empty($vars['second_promo_code'])) {
                $get_amount = $db->query("SELECT SUM(amount) as amount FROM payments WHERE user_id='$user_id'")->fetch(PDO::FETCH_ASSOC);
                if (!empty($get_amount)) {
                    $vars['amount_payed'] = $get_amount['amount'];
                }
            }
        }

        if (empty($vars['member_until']) || ($vars['member_until'] < date('Y-m-d'))) {

            $limit_date = date('Y-m-d', strtotime("+7 day", strtotime($vars['member_until'])));

            if (date('Y-m-d') < $limit_date) {
                $vars['sub_state'] = 'grace';
            } else {
                $vars['sub_state'] = 'expired';
            }
        } else {
            $vars['sub_state'] = 'active';
        }

        if ($vars['sub_state'] == 'expired') {
            $vars['max_annonces'] = 5;
            $vars['active_plan'] = 0;
        }

        return $vars;
    }

    static public function checkLogin($login, $password)
    {
        $db = \Nx\DI::get('db');
        $stmt = $db->prepare("SELECT * FROM user WHERE (email = ? OR username = ?)");
        $stmt->execute([$login, $login]);
        $stmt->setFetchMode(\PDO::FETCH_CLASS, "User");

        if ($stmt->rowCount() == 0) {
            throw new \Exception("Bad login or password", 1024);
        } else {
            $user = $stmt->fetch();

            $stmt->closeCursor();

            if (password_verify($password, $user->password)) {
                if (!empty($user->deleted)) {
                    throw new \Exception("Account deactivated", 3000);
                }

                return $user;
            } else {
                throw new \Exception("Bad login or password", 1024);
            }
        }
    }

    public function save(\PDO $db)
    {
        unset($this->password);
        return $this->traitSave($db);
    }

    static protected function toErrorMessage(\Exception $e, $method)
    {
        switch ($e->getCode()) {
            case 23000:
                if (strpos($e->getMessage(), "'email'")) {
                    throw new Exception("Adresse mail déjà utilisée", 3001);
                }
                if (strpos($e->getMessage(), "'username'")) {
                    throw new Exception("Nom d'utilisateur déjà utilisée", 3002);
                }
                break;
        }

        throw $e;
    }

    //S'il faut faire une action une fois le compte crée
    protected static function _nx_postCreate(User $user)
    {
        $db = \Nx\DI::get('db');

        //Création des fake annonces selon le nombre d'annonces définies

        for ($nb = 1; $nb <= $user->max_annonces; $nb++) {
            $annonceData = [
                'user_unique_id' => $user->unique_id,
                'title' => 'Logement n°' . $nb,
                'type' => 'house', // house ou flat
                'address' => 'X',
                'zipcode' => 'X',
                'city' => 'X',
                'country' => 'X',
                'size' => 99,
                'floor' => 'X',
                'is_elevator' => 99,
                'arrival_hour' => 'X',
                'leaving_hour' => 'X',
                'early_check_in' => 99,
                'late_check_out' => 99,
                'is_deposit' => 99,
                'nb_couchages' => 99,
                'equipements_list' => 'X',
                'consommables_list' => 'X',
                'extra_prestations' => 99,
                'reglement_list' => 'X',
                'is_centralized_messagerie' => 99,
                'minimum_travel_duration' => 99,
                'maximum_travel_duration' => 'X',
                'limit_reservation_hour_same_day' => 'X',
                'month_reservation_average' => 99,
                'is_automatic_message' => 99,
                'is_self_entry' => 99,
                'entry_guide_link' => 'X',
                'refund_political_link' => 'X',
                'is_parking' => 99,
                'user_makes_sav' => 99,
                'is_tv_code' => 99,
                'is_bags_deposit' => 99,
                'trash_location' => 'X',
                'other_points' => 'X',
                'autonomy_value' => 99,
            ];

            // $wanted_email = Email::_nx_getOne(1, [], $db);
            Annonce::_nx_create($annonceData, $db);
            // Construction des champs
            // $fields = array_keys($annonceData);
            // $placeholders = array_map(fn($f) => ':' . $f, $fields);

            // $sql = "INSERT INTO annonces (" . implode(',', $fields) . ")
            // VALUES (" . implode(',', $placeholders) . ")";

            // $stmt = $db->prepare($sql);
            // $stmt->execute($annonceData);
        }

        $username = $user->username;

        $wanted_email = Email::_nx_getOne(1, [], $db);

        $mailContent = $wanted_email->content;

        //Send mail to client
        $to_find = [
            '{{site_url}}',
            '{{username}}'
        ];

        $to_replace = [
            SITE_URL,
            $username
        ];

        $mailContent  = str_replace($to_find, $to_replace, $mailContent);

        APPUP::addToBrevoList(12, $user->email);
        try {
            APPUP::sib_mail(
                $user->email,
                $user->email,
                $wanted_email->subject,
                $mailContent
            );
        } catch (Exception $e) {
            throw new Exception($e->getMessage(), 40600);
        }
    }

    /**
     * Update user's password
     * @access_level: 0
     * @param string $password Sender username
     * @param string $key email's sender
     * @return bool Sent or not
     **/
    public function changePassword($password, $key)
    {

        if ($key != 'XMN(g~jcH56q>em') {
            throw new \Exception("Erreur durant l'opération", 3007);
        }

        if (strlen($password) < 6) {
            $error_message = 'Mot de passe trop court (min 6 caractères).';
            throw new \Exception($error_message, 3004);
        }

        $db = \Nx\DI::get('db');

        $password = password_hash($password, PASSWORD_BCRYPT);
        $user_id = $this->id;

        $db->query("UPDATE user SET password='$password' WHERE id=$user_id");

        $log = new Log;
        $log->user_id = $user_id;
        $log->action = 'Vous avez modifié votre mot de passe.';
        $log->save($db);

        return true;
    }


    /**
     * Search anything
     * @access_level: 10
     * @return array List of results
     **/
    public function generateUUID()
    {
        return APPUP::generateUUIDSafe() . '-' . time();
    }

    /**
     * Search anything
     * @access_level: 10
     * @param string $search String to search
     * @param string $type Type of search
     * @return array List of results
     **/
    public function search($search, $type)
    {
        $db = \Nx\DI::get('db');
        $me = \Nx\DI::get('user');


        if ($me->access_level > 10) {
            $user_filter = '';
        } else {
            $user_unique_id = $me->unique_id;
            $user_filter = " AND user_unique_id='$user_unique_id'";

            if ($me->access_level == 10 && $type == 'user') {
                return [];
            }
        }

        $data = [
            $type => []
        ];

        switch ($type) {
            case 'annonce':
                $get_annonces = $db->query("SELECT * FROM annonces_list WHERE (title LIKE '%$search%' OR address LIKE '%$search%' OR zipcode LIKE '%$search%' OR city LIKE '%$search%' OR unique_reference LIKE '%$search%') $user_filter")->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($get_annonces)) {
                    $data[$type] = $get_annonces;
                }
                break;
            case 'user':
                $get_users = $db->query("SELECT * FROM user WHERE (username LIKE '%$search%' OR email LIKE '%$search%' OR first_name LIKE '%$search%' OR last_name LIKE '%$search%')")->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($get_users)) {
                    $data[$type] = $get_users;
                }
                break;

            case 'reference':
                $get_annonces = $db->query("SELECT * FROM annonces_list WHERE unique_reference = '$search'")->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($get_annonces)) {
                    $data[$type] = $get_annonces;
                }
                break;

            default:
                return [];
                break;
        }

        return $data;
    }

    /**
     * Update UUIDs
     * @access_level: 100
     * @return array List of results
     **/
    public function updateUUID()
    {
        $db = \Nx\DI::get('db');

        $annonces = $db->query("SELECT GROUP_CONCAT(unique_reference) AS ref_list FROM annonces ORDER BY id ASC")->fetch(PDO::FETCH_ASSOC);
        $all_references = explode(',', $annonces['ref_list']);

        $all_annonces = $db->query("SELECT id FROM annonces ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);


        foreach ($all_annonces as $ann) {

            $new_ref = rand(10000000, 99999999);

            while (in_array($new_ref, $all_references)) {
                $new_ref = rand(10000000, 99999999);
            }

            $annonce_id = $ann['id'];
            $db->query("UPDATE annonces SET unique_reference='$new_ref' WHERE id='$annonce_id'");
        }

        return true;
    }

    /**
     * Get datas for reecall
     * @access_level: 0
     * @param int $unique_reference Unqique reference of item to search
     * @return array List of results
     **/
    public function reecallAnnonces($unique_reference)
    {
        if ($unique_reference != '49337120') {
            if (empty($_SERVER['HTTP_APPUP_PLATFORM'])) {
                throw new Exception("Access denied for your platform, please contact developer.", 30012);
            }

            if ($_SERVER['HTTP_APPUP_PLATFORM'] != '$7Oth6g!mFZ^3r92*Nk') {
                throw new Exception("Access denied for your platform, please contact developer.", 30013);
            }
        }

        $db = \Nx\DI::get('db');

        $unique_reference = (int) $unique_reference;
        $annonce = $db->query("SELECT
            unique_reference,
            title,
            address,
            zipcode,
            city,
            country,
            size,
            floor,
            building_code,
            key_box_code,
            is_elevator,
            arrival_hour,
            leaving_hour,
            early_check_in,
            early_check_rules,
            late_check_out,
            late_check_rules,
            is_deposit,
            deposit_rules,
            deposit_refund,
            nb_couchages,
            extra_prestations,
            extra_prestations_details,
            is_self_entry,
            entry_guide_link,
            refund_political_link,
            is_parking,
            parking_possibilities,
            is_wifi,
            wifi_user,
            wifi_password,
            is_tv_code,
            tv_code,
            is_bags_deposit,
            bags_deposit_rules,
            trash_location,
            consommables_list,
            reglement_list,
            heater_type,
            is_other_clim,
            is_other_electric_dash,
            is_other_poi_around,
            is_other_tv_more_chanels,
            average_ttt,
            have_fan,
            bike_room_details,
            video_check_in,
            shop_link,
            recurring_answers
        FROM annonces WHERE unique_reference='$unique_reference' LIMIT 1")->fetch(PDO::FETCH_ASSOC);


        if (empty($annonce)) {
            throw new Exception("No data found with this unique reference.", 30014);
        } else {
            //Rajouter consommables
            $annonce['consommables'] = [];
            $annonce['reglement'] = [];

            if (!empty($annonce['consommables_list'])) {
                $consommables_list = $annonce['consommables_list'];
                $annonce['consommables'] = $db->query("SELECT name_fr as name FROM consommables WHERE id IN ($consommables_list)")->fetchAll(PDO::FETCH_ASSOC);
            }

            //Rajouter consommables
            if (!empty($annonce['reglement_list'])) {
                $consommables_list = $annonce['reglement_list'];
                $annonce['reglement'] = $db->query("SELECT name_fr as name FROM reglement_interieur WHERE id IN ($consommables_list)")->fetchAll(PDO::FETCH_ASSOC);
            }

            $annonce['size'] = (int) $annonce['size'];
            $annonce['floor'] = (int) $annonce['floor'];
            $annonce['is_elevator'] = (int) $annonce['is_elevator'];
            $annonce['early_check_in'] = (int) $annonce['early_check_in'];
            $annonce['late_check_out'] = (int) $annonce['late_check_out'];
            $annonce['is_deposit'] = (int) $annonce['is_deposit'];
            $annonce['nb_couchages'] = (int) $annonce['nb_couchages'];
            $annonce['extra_prestations'] = (int) $annonce['extra_prestations'];
            $annonce['is_self_entry'] = (int) $annonce['is_self_entry'];
            $annonce['is_parking'] = (int) $annonce['is_parking'];
            $annonce['is_wifi'] = (int) $annonce['is_wifi'];
            $annonce['is_tv_code'] = (int) $annonce['is_tv_code'];
            $annonce['is_bags_deposit'] = (int) $annonce['is_bags_deposit'];

            $annonce['reecall_unique_reference'] = (int) $annonce['unique_reference'];
            $annonce['reecall_address'] = $annonce['address'] . ' ' . $annonce['zipcode'] . ' ' . $annonce['city'] . ' ' . $annonce['country'];
            $annonce['reecall_size'] = $annonce['size'] . ' mètres carrés';
            $annonce['reecall_floor'] = ($annonce['floor'] == 1) ? 'Premier étage' : (($annonce['floor'] == 0) ? 'Rez-de-chaussée' : $annonce['floor'] . 'ème étage');
            $annonce['reecall_building_code'] = $annonce['building_code'];
            $annonce['reecall_key_box_code'] = $annonce['key_box_code'];
            $annonce['reecall_is_elevator'] = (!empty($annonce['is_elevator'])) ? 'Oui' : 'Non';
            $annonce['reecall_arrival_hour'] = $annonce['arrival_hour'];
            $annonce['reecall_leaving_hour'] = $annonce['leaving_hour'];
            $annonce['reecall_early_check_in'] = (!empty($annonce['early_check_in'])) ? 'Oui' : 'Non';
            $annonce['reecall_early_check_rules'] = (!empty($annonce['early_check_rules'])) ? $annonce['early_check_rules'] : null;
            $annonce['reecall_late_check_out'] = (!empty($annonce['late_check_out'])) ? 'Oui' : 'Non';
            $annonce['reecall_late_check_rules'] = (!empty($annonce['late_check_rules'])) ? $annonce['late_check_rules'] : null;
            $annonce['reecall_is_deposit'] = (!empty($annonce['is_deposit'])) ? 'Oui' : 'Non';
            $annonce['reecall_deposit_rules'] = (!empty($annonce['deposit_rules'])) ? $annonce['deposit_rules'] : null;
            $annonce['reecall_deposit_refund'] = (!empty($annonce['deposit_refund'])) ? $annonce['deposit_refund'] : null;
            $annonce['reecall_nb_couchages'] = $annonce['nb_couchages'] . ' couchages';
            $annonce['reecall_extra_prestations'] = (!empty($annonce['extra_prestations'])) ? 'Oui' : 'Non';
            $annonce['reecall_extra_prestations_details'] = (!empty($annonce['extra_prestations_details'])) ? $annonce['extra_prestations_details'] : null;
            $annonce['reecall_is_self_entry'] = (!empty($annonce['is_self_entry'])) ? 'Oui' : 'Non';
            $annonce['reecall_entry_guide_link'] = (!empty($annonce['entry_guide_link'])) ? $annonce['entry_guide_link'] : null;
            $annonce['reecall_refund_political_link'] = (!empty($annonce['refund_political_link'])) ? $annonce['refund_political_link'] : null;
            $annonce['reecall_is_parking'] = (!empty($annonce['is_parking'])) ? 'Oui' : 'Non';
            $annonce['reecall_parking_possibilities'] = (!empty($annonce['parking_possibilities'])) ? $annonce['parking_possibilities'] : null;
            $annonce['reecall_is_wifi'] = (!empty($annonce['is_wifi'])) ? 'Oui' : 'Non';
            $annonce['reecall_wifi_user'] = (!empty($annonce['wifi_user'])) ? $annonce['wifi_user'] : null;
            $annonce['reecall_wifi_password'] = (!empty($annonce['wifi_password'])) ? $annonce['wifi_password'] : null;
            $annonce['reecall_is_tv_code'] = (!empty($annonce['is_tv_code'])) ? 'Oui' : 'Non';
            $annonce['reecall_tv_code'] = (!empty($annonce['tv_code'])) ? $annonce['tv_code'] : null;
            $annonce['reecall_is_bags_deposit'] = (!empty($annonce['is_bags_deposit'])) ? 'Oui' : 'Non';
            $annonce['reecall_bags_deposit_rules'] = (!empty($annonce['bags_deposit_rules'])) ? $annonce['bags_deposit_rules'] : null;
            $annonce['reecall_trash_location'] = (!empty($annonce['trash_location'])) ? $annonce['trash_location'] : null;
            $annonce['reecall_consommables'] = $annonce['consommables'];
            $annonce['reecall_reglement'] = $annonce['reglement'];
        }

        return $annonce;
    }



    /**
     * Send contact form
     * @access_level: 0
     * @param string $token token for secure call
     * @return bool Bought or not
     **/
    public function beds24Cron($token)
    {
        $db = \Nx\DI::get('db');
        $return = false;

        if ($this->channel_manager_used != 1) {
            return $return;
        }

        if ($token != '9sLs|Ijw+yxs9}kn') {
            return $return;
        }

        //Check that the API KEY provided in the account works fine
        $params = [
            'authentication' => [
                'apiKey' => $this->channel_api
            ]
        ];

        $get_account = APPUP::beds24Curl('getAccount', $params);
        $calls_done = 1;

        $nb_annonces_passed = 0;

        $nb_bookings_checked = 0;
        $nb_bookings_added = 0;
        $nb_messages_checked = 0;
        $nb_messages_added = 0;

        $account_error = null;
        $bookings_error = null;
        $messages_error = null;

        try {

            //If we don't have an error in the API key
            if (empty($get_account['error'])) {

                //Get all bookings for the current user
                $get_existing_bookings = Booking::_nx_getList(['fields' => 'channel_id,user_unique_id,booking_id', 'filter' => ['channel_id,eq,' . $this->channel_manager_used, 'user_unique_id,eq,' . $this->unique_id]], $db);

                $booking_ids = [];
                if (!empty($get_existing_bookings)) {
                    foreach ($get_existing_bookings as $booking) {
                        $booking_ids[] = $booking->booking_id;
                    }

                    $booking_id_list = implode(',', $booking_ids);
                }


                //Get all messages for the current user
                $get_existing_messages = BookingMessage::_nx_getList(['fields' => 'booking_id,message_id', 'filter' => ['booking_id,in,' . $booking_id_list]], $db);

                $booking_messages_ids = [];
                if (!empty($get_existing_messages)) {
                    foreach ($get_existing_messages as $msg) {
                        $booking_messages_ids[] = $msg->message_id;
                    }
                }

                //Get Annonces with a channel_item_id
                $annonces_to_check = Annonce::_nx_getList(['fields' => 'id,unique_id,user_unique_id,channel_item_id,deleted', 'filter' => ['user_unique_id,eq,' . $this->unique_id, 'channel_item_id,nnull', 'deleted,eq,0']], $db);

                if (!empty($annonces_to_check)) {
                    $annonces_counter = 0;
                    foreach ($annonces_to_check as $annonce) {
                        $params = [
                            'authentication' => [
                                'apiKey' => $this->channel_api,
                                'propKey' => $annonce->channel_item_id
                            ]
                        ];

                        $get_bookings = APPUP::beds24Curl('getBookings', $params);
                        $calls_done++;

                        if (empty($get_bookings['error'])) {
                            if (!empty($get_bookings)) {
                                foreach ($get_bookings as $booking) {
                                    $nb_bookings_checked++;

                                    if (in_array($booking['bookId'], $booking_ids)) {
                                        continue;
                                    } else {
                                        try {
                                            //Send bookings in DB
                                            $bk = new Booking;
                                            $bk->user_unique_id = $this->unique_id;
                                            $bk->channel_id = $this->channel_manager_used;
                                            $bk->property_id = $annonce->channel_item_id;
                                            $bk->booking_id = $booking['bookId'];
                                            $bk->booking_start_date = $booking['firstNight'];
                                            $bk->booking_end_date = $booking['lastNight'];
                                            $bk->first_name = $booking['guestFirstName'];
                                            $bk->last_name = $booking['guestName'];
                                            $bk->phone = $booking['guestPhone'];
                                            $bk->platform = $booking['referer'];
                                            $bk->save($db);
                                        } catch (Exception $e) {
                                            // $db->rollBack();
                                        }
                                        //Add booking to the list of existing bookings because we just added it in DB
                                        $booking_ids[] = $booking['bookId'];
                                        $nb_bookings_added++;
                                    }
                                }
                            }
                        } else {
                            $bookings_error .= 'Annonce : ' . $annonce->channel_item_id . ' • ' . $get_bookings['error'] . '<br>';
                            if ($get_bookings['error'] == 'Usage limit exceeded in last 5 minutes') {
                                var_dump('Erreur, on dort 5 minutes à ' . date('H:i:s') . '<br>');
                                sleep(350);
                                var_dump('Dodo effectué, on reprend à ' . date('H:i:s') . '<br>');
                            }
                        }


                        // $nb_pages = 3;

                        // for ($i = 1; $i <= $nb_pages; $i++) {
                        $params = [
                            'authentication' => [
                                'apiKey' => $this->channel_api,
                                'propKey' => $annonce->channel_item_id
                            ]
                        ];


                        $get_messages = APPUP::beds24Curl('getMessages', $params);
                        $calls_done++;

                        if (empty($get_messages['error'])) {
                            if (!empty($get_messages)) {
                                foreach ($get_messages as $message) {
                                    $nb_messages_checked++;
                                    if (!empty($booking_messages_ids) && in_array($message['messageId'], $booking_messages_ids)) {
                                        continue;
                                    } else {
                                        if (in_array($message['bookId'], $booking_ids)) {
                                            //Send messages in DB
                                            try {

                                                $mess = new BookingMessage;
                                                $mess->booking_id = $message['bookId'];
                                                $mess->message_id = $message['messageId'];
                                                $mess->author = $message['author'];
                                                $mess->message = $message['message'];
                                                $mess->message_date = date('Y-m-d H:i:s', strtotime($message['time']) + 7200);
                                                if ($message['author'] == 'host') {
                                                    $mess->is_read = 1;
                                                }
                                                $mess->save($db);

                                                //Un-processed the conversation
                                                if ($message['author'] != 'host') {
                                                    $booking_id = $message['bookId'];
                                                    $booking_to_update = $db->query("SELECT id FROM bookings WHERE booking_id='$booking_id' AND is_processed=1")->fetch(PDO::FETCH_ASSOC);

                                                    if (!empty($booking_to_update)) {
                                                        $id_to_update = $booking_to_update['id'];

                                                        $db->query("UPDATE bookings SET is_processed=0 WHERE id=$id_to_update");
                                                    }
                                                }

                                                $nb_messages_added++;
                                            } catch (Exception $e) {
                                                //throw $th;
                                            }
                                        }
                                    }
                                }
                            }
                        } else {
                            $messages_error = $get_messages['error'];

                            if ($get_messages['error'] == 'Usage limit exceeded in last 5 minutes') {
                                var_dump('Erreur, on dort 5 minutes à ' . date('H:i:s') . '<br>');
                                sleep(350);
                                var_dump('Dodo effectué, on reprend à ' . date('H:i:s') . '<br>');
                            }

                            // throw new Exception("Erreur get Messages", 100003);
                        }

                        $nb_annonces_passed++;
                        $annonces_counter++;

                        //Sleep 5 minutes before continue
                        if ($calls_done % 45 == 0) {
                            sleep(350);
                        }
                        // }
                    }
                }

                $return = true;
            } else {
                $account_error = $get_account['error'];
                // throw new Exception("Erreur get account", 100001);
            }
        } catch (Exception $e) {
        }

        $return = [
            'nb_annonces_passed' => $nb_annonces_passed,
            'nb_bookings_checked' => $nb_bookings_checked,
            'nb_bookings_added' => $nb_bookings_added,
            'nb_messages_checked' => $nb_messages_checked,
            'nb_messages_added' => $nb_messages_added,
            'account_error' => $account_error,
            'bookings_error' => $bookings_error,
            'messages_error' => $messages_error
        ];

        return $return;
    }

    /**
     * Send message
     * @access_level: 0
     * @param string $token Full Content
     * @return bool Bought or not
     **/
    public function sendMessage($token)
    {
        ini_set('max_execution_time', 900);
        $db = \Nx\DI::get('db');
        $me = \Nx\DI::get('user');

        $token = (array) JWT::decode($token, JWT_KEY);

        $booking_id = $token['booking_id'];
        $get_booking = $db->query("SELECT * FROM bookings WHERE booking_id='$booking_id' FOR UPDATE")->fetch(PDO::FETCH_ASSOC);

        switch ($get_booking['channel_id']) {
            //Handle Beds24
            case 1:

                $user_unique_id = $get_booking['user_unique_id'];
                $get_user = $db->query("SELECT * FROM user WHERE unique_id='$user_unique_id'")->fetch(PDO::FETCH_ASSOC);

                $auth_token = $get_user['beds24_auth_token'];

                $message = $token['message'];
                $booking_id = $token['booking_id'];

                $stmt = $db->prepare("SELECT * FROM bookings_messages WHERE booking_id = :booking_id AND message = :message ORDER BY id DESC LIMIT 0, 30");
                $stmt->bindParam(':booking_id', $booking_id);
                $stmt->bindParam(':message', $message);
                $stmt->execute();
                $last_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);


                if (empty($last_messages)) {
                    $params = [
                        [
                            'bookingId' => $booking_id,
                            'message' => $token['message']
                        ]
                    ];

                    try {
                        APPUP::beds24Message($auth_token, $params);
                    } catch (Exception $e) {
                        throw new Exception($e->getMessage(), 40003);
                    }
                }

                return true;
                break;

            //Handle Superhote
            case 2:
                $bearer = $db->query("SELECT sh_bearer FROM configuration WHERE id=1")->fetch(PDO::FETCH_ASSOC)['sh_bearer'];

                $bearer_header = 'Authorization:Bearer ' . $bearer;
                $head = [
                    $bearer_header,
                    'Content-Type: application/json'
                ];

                switch ($get_booking['platform']) {
                    case 'Airbnb.com':
                        $type = 'airbnb';
                        break;

                    default:
                        $type = 'mail';
                        break;
                }

                $params = [
                    'booking_id' => $token['booking_id'],
                    'message' => $token['message'],
                    'type' => $type
                ];


                $api_url = 'https://albert.superhote.com/';
                $endpoint = 'messages';
                $query_type = 'POST';


                //Superhote Connexion
                $curl = curl_init($api_url . $endpoint);
                curl_setopt($curl, CURLOPT_HEADER, 1);
                curl_setopt($curl, CURLOPT_HTTPHEADER, $head);
                curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $query_type);

                if (!empty($params)) {
                    curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($params));
                }

                curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                $resp = curl_exec($curl);
                curl_close($curl);

                $resp = trim(str_replace("HTTP/1.1 100 Continue", "", $resp));

                list($headers, $content) = preg_split("/\n\s*?\n/m", $resp, 2);

                $result = json_decode(trim($content), true);


                // L'appel veut pas marcher je sais pas pourquoi donc en direct !!
                // APPUP::shCurl('messages', $head, json_encode($params), 'POST');


                //Get  messages du current booking
                $current_booking_id = $token['booking_id'];
                $booking_messages_ids = $db->query("SELECT message_id FROM bookings_messages WHERE booking_id='$current_booking_id' ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN);

                $booking_messages = APPUP::shCurl('bookings/' . $current_booking_id . '/messages', $bearer_header);

                $unprocess_booking = false;

                //Foreach messages
                foreach ($booking_messages as $message) {
                    //Check message to add it or not
                    if (!empty($booking_messages_ids) && in_array($message['message_id'], $booking_messages_ids)) {
                        continue;
                    } else {
                        // die('On cree le mess');
                        //Send messages in DB
                        try {
                            $mess = new BookingMessage;
                            $mess->booking_id = $current_booking_id;
                            $mess->message_id = $message['message_id'];

                            //Check if user or guest
                            if ($message['from'] == 'user') {
                                $mess->author = 'host';
                                $mess->is_read = 1;
                            } else {
                                $mess->author = 'guest';
                                $unprocess_booking = true;
                            }

                            $mess->message = $message['message'];
                            $mess->message_date = $message['created_at'];

                            $mess->save($db);
                        } catch (Exception $e) {
                        }
                    }
                }


                //Un-processed the conversation
                if (!empty($unprocess_booking)) {
                    $booking_to_update = $db->query("SELECT id FROM bookings WHERE booking_id='$current_booking_id' AND is_processed=1")->fetch(PDO::FETCH_ASSOC);

                    if (!empty($booking_to_update)) {
                        $id_to_update = $booking_to_update['id'];

                        $db->query("UPDATE bookings SET is_processed=0 WHERE id=$id_to_update");
                    }
                }
                break;
        }

        return true;
    }

    /**
     * Search Conversation
     * @access_level: 50
     * @param string $search String to search
     * @return array List of results
     **/
    public function searchConversation($search)
    {
        $db = \Nx\DI::get('db');
        $me = \Nx\DI::get('user');


        // $format_date = date('Y-m-d OO:OO:OO', strtotime($search));

        $get_bookings = $db->query("SELECT * FROM bookings WHERE (first_name LIKE '%$search%' OR last_name LIKE '%$search%' OR booking_id LIKE '$search%' OR phone LIKE '%$search%' OR booking_start_date = '$search 00:00:00')")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($get_bookings)) {
            return $get_bookings;
        } else {
            return [];
        }
    }


    // /**
    //  * SH Cron
    //  * @access_level: 0
    //  * @param string $token token for secure call
    //  * @return bool Bought or not
    //  **/
    // public function shCron($token)
    // {
    //     die();
    //     $db = \Nx\DI::get('db');
    //     $return = false;

    //     if ($this->channel_manager_used != 2) {
    //         return $return;
    //     }

    //     if ($token != '9sLs|Ijw+yxs9}kn') {
    //         return $return;
    //     }

    //     $bearer = $db->query("SELECT sh_bearer FROM configuration WHERE id=1")->fetch(PDO::FETCH_ASSOC)['sh_bearer'];

    //     $bearer_header = 'Authorization:Bearer ' . $bearer;

    //     //Get all bookings for the current user
    //     $get_existing_bookings = Booking::_nx_getList(['fields' => 'channel_id,user_unique_id,booking_id', 'filter' => ['channel_id,eq,' . $this->channel_manager_used, 'user_unique_id,eq,' . $this->unique_id]], $db);

    //     $booking_id_list = '';
    //     $booking_ids = [];
    //     if (!empty($get_existing_bookings)) {
    //         foreach ($get_existing_bookings as $booking) {
    //             $booking_ids[] = $booking->booking_id;
    //         }

    //         $booking_id_list = implode(',', $booking_ids);
    //     }

    //     die();

    //     //Get all messages for the current user
    //     $get_existing_messages = BookingMessage::_nx_getList(['fields' => 'booking_id,message_id', 'filter' => ['booking_id,in,' . $booking_id_list]], $db);

    //     $booking_messages_ids = [];
    //     if (!empty($get_existing_messages)) {
    //         foreach ($get_existing_messages as $msg) {
    //             $booking_messages_ids[] = $msg->message_id;
    //         }
    //     }

    //     //Get all our messages on SH account (Change limit if needed)
    //     $sh_messages = APPUP::shCurl('messages?sortby=message', $bearer_header);

    //     //Check if status is success, and remove it
    //     if ($sh_messages['status'] != 'success') {
    //         die('Status error');
    //     } else {
    //         unset($sh_messages['status']);

    //         //Clean entries without messages
    //         $cleaned_sh_messages = [];
    //         foreach ($sh_messages['bookings'] as $mess) {

    //             if (!empty($mess['messages'])) {
    //                 array_push($cleaned_sh_messages, $mess);
    //             }
    //         }
    //     }

    //     $allowed_rental_ids = [];
    //     //Get annonces to check
    //     $annonces_to_check = Annonce::_nx_getList(['fields' => 'id,unique_id,user_unique_id,channel_item_id,deleted', 'filter' => ['user_unique_id,eq,' . $this->unique_id, 'channel_item_id,nnull', 'deleted,eq,0']], $db);

    //     if (!empty($annonces_to_check)) {
    //         foreach ($annonces_to_check as $annonce) {
    //             array_push($allowed_rental_ids, $annonce->channel_item_id);
    //         }

    //         //Handle booking information
    //         foreach ($cleaned_sh_messages as $booking) {
    //             //If the parsed booking is in our properties, we can continue
    //             if (in_array($booking['rental_id'], $allowed_rental_ids)) {
    //                 die('a');
    //                 if (!in_array($booking['id'], $booking_ids)) {

    //                     $booking_id = $booking['id'];
    //                     try {
    //                         //Send bookings in DB
    //                         $bk = new Booking;
    //                         $bk->user_unique_id = $this->unique_id;
    //                         $bk->channel_id = $this->channel_manager_used;
    //                         $bk->property_id = $booking['rental_id'];
    //                         $bk->booking_id = $booking['id'];
    //                         $bk->booking_start_date = $booking['checking'];
    //                         $bk->booking_end_date = $booking['checkout'];
    //                         $bk->first_name = $booking['guest']['first_name'];
    //                         $bk->last_name = $booking['guest']['last_name'];
    //                         $bk->phone = $booking['guest']['phone'];
    //                         $bk->platform = $booking['channel']['name'];
    //                         $bk->save($db);
    //                     } catch (Exception $e) {
    //                     }
    //                     //Add booking to the list of existing bookings because we just added it in DB
    //                     $booking_ids[] = $booking['id'];
    //                 }


    //                 $unprocess_booking = false;
    //                 //Foreach messages
    //                 foreach ($booking['messages'] as $message) {
    //                     //Check message to add it or not
    //                     if (!empty($booking_messages_ids) && in_array($message['id'], $booking_messages_ids)) {
    //                         continue;
    //                     } else {
    //                         //Send messages in DB
    //                         try {
    //                             $mess = new BookingMessage;
    //                             $mess->booking_id = $message['booking_id'];
    //                             $mess->message_id = $message['id'];

    //                             //Check if user or guest
    //                             if ($message['from'] == 'user') {
    //                                 // $mess->author = $message['user']['first_name'] . ' ' . $message['user']['last_name'];
    //                                 $mess->author = 'host';
    //                             } else {
    //                                 // $mess->author = $booking['guest']['first_name'] . ' ' . $booking['guest']['last_name'];
    //                                 $mess->author = 'guest';
    //                             }

    //                             $mess->message = $message['text'];
    //                             $mess->message_date = $message['created_at'];
    //                             if ($message['from'] == 'user') {
    //                                 $mess->is_read = 1;
    //                             }
    //                             $mess->save($db);

    //                             if ($message['from'] != 'user') {
    //                                 $unprocess_booking = true;
    //                             }
    //                         } catch (Exception $e) {
    //                         }
    //                     }
    //                 }


    //                 //Un-processed the conversation
    //                 if (!empty($unprocess_booking)) {
    //                     $booking_to_update = $db->query("SELECT FOR UPDATE id FROM bookings WHERE booking_id='$booking_id' AND is_processed=1")->fetch(PDO::FETCH_ASSOC);

    //                     if (!empty($booking_to_update)) {
    //                         $id_to_update = $booking_to_update['id'];

    //                         $db->query("UPDATE bookings SET is_processed=0 WHERE id=$id_to_update");
    //                     }
    //                 }
    //             }
    //         }

    //         $return = true;
    //     } else {
    //         $return = false;
    //     }

    //     return $return;
    // }


    // // /**
    // //  * SH Cron
    // //  * @access_level: 0
    // //  * @param string $token token for secure call
    // //  * @return bool Bought or not
    // //  **/
    // // public function superhote($token)
    // // {
    // //     $db = \Nx\DI::get('db');
    // //     $current_channel_id = 2;

    // //     if ($token != '9sLs|Ijw+yxs9}kn') {
    // //         throw new Exception("Appup invalid token", 90000);
    // //     }

    // //     //Check if cron is in progress
    // //     $config = $db->query("SELECT sh_bearer,sh_cron_in_progress FROM configuration WHERE id=1")->fetch(PDO::FETCH_ASSOC);

    // //     // //If cron is in progress, we stop the process
    // //     // if (!empty($config['sh_cron_in_progress'])) {
    // //     //     sleep(30);

    // //     //     $config = $db->query("SELECT sh_bearer,sh_cron_in_progress FROM configuration WHERE id=1")->fetch(PDO::FETCH_ASSOC);
    // //     //     if (!empty($config['sh_cron_in_progress'])) {
    // //     //         throw new Exception("Cron is actually in progress, try again later", 90001);
    // //     //     }
    // //     // }

    // //     //If we can survive here, we set the cron in progress to 1
    // //     // $db->query("UPDATE configuration SET sh_cron_in_progress=1 WHERE id=1");

    // //     $now = date('Y-m-d H:i:s');
    // //     //Get users concerned by the cron
    // //     $sh_users = $db->query("SELECT u.id,u.unique_id,u.username, GROUP_CONCAT(b.booking_id) as all_bookings_ids FROM user u left join bookings b on b.user_unique_id=u.unique_id WHERE u.channel_manager_used=$current_channel_id AND u.deleted=0 AND member_until>='$now' GROUP BY u.id ORDER BY u.id DESC")->fetchAll(PDO::FETCH_ASSOC);

    // //     if (!empty($sh_users)) {

    // //         $users_ids = [];
    // //         $all_bookings_list = [];
    // //         foreach ($sh_users as $user) {
    // //             if (!empty($user['all_bookings_ids'])) {
    // //                 $user['all_bookings_ids'] = substr($user['all_bookings_ids'], 0, -1);
    // //                 array_push($all_bookings_list, $user['all_bookings_ids']);
    // //             }
    // //             array_push($users_ids, $user['id']);
    // //         }

    // //         $users_ids_list = implode(',', $users_ids);

    // //         $booking_messages_ids = [];
    // //         if (!empty($all_bookings_list)) {
    // //             $full_bookings_list_array = explode(',', $all_bookings_list[0]);

    // //             $booking_messages_ids = $db->query("SELECT message_id FROM bookings_messages WHERE booking_id IN ($all_bookings_list[0]) ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN);
    // //         }

    // //         //Start SH calls
    // //         $bearer_header = 'Authorization:Bearer ' . $config['sh_bearer'];

    // //         $sh_messages = APPUP::shCurl('messages?sortby=message', $bearer_header);

    // //         if (empty($sh_messages)) {
    // //             $db->query("UPDATE configuration SET sh_cron_in_progress=0 WHERE id=1");
    // //             throw new Exception("No messages from SH", 90002);
    // //         } else {
    // //             //Get annonces to check
    // //             $annonces_to_check = $db->query("SELECT a.channel_item_id FROM annonces a JOIN user u on u.id IN ($users_ids_list) AND u.unique_id=a.user_unique_id WHERE a.channel_item_id IS NOT NULL AND a.deleted=0")->fetchAll(PDO::FETCH_ASSOC);

    // //             if (!empty($annonces_to_check)) {

    // //                 $allowed_rental_ids = [];
    // //                 foreach ($annonces_to_check as $annonce) {
    // //                     array_push($allowed_rental_ids, $annonce['channel_item_id']);
    // //                 }

    // //                 //Handle booking information
    // //                 foreach ($sh_messages as $booking) {

    // //                     //If the parsed booking is in our properties, we can continue
    // //                     if (in_array($booking['rental_id'], $allowed_rental_ids)) {
    // //                         $current_booking_id = $booking['booking_id'];
    // //                         //If I don't already have the booking

    // //                         // var_dump($current_booking_id);
    // //                         // var_dump($full_bookings_list_array);
    // //                         // die();
    // //                         if (!in_array($current_booking_id, $full_bookings_list_array)) {
    // //                             try {
    // //                                 //Send bookings in DB
    // //                                 $bk = new Booking;
    // //                                 $bk->user_unique_id = $this->unique_id;
    // //                                 $bk->channel_id = $this->channel_manager_used;
    // //                                 $bk->property_id = $booking['rental_id'];
    // //                                 $bk->booking_id = $current_booking_id;
    // //                                 $bk->booking_start_date = $booking['checking'];
    // //                                 $bk->booking_end_date = $booking['checkout'];
    // //                                 $bk->first_name = $booking['guest_first_name'];
    // //                                 $bk->last_name = $booking['guest_last_name'];
    // //                                 $bk->phone = $booking['guest_phone'];
    // //                                 $bk->platform = $booking['channel_name'];
    // //                                 $bk->save($db);
    // //                             } catch (Exception $e) {
    // //                                 // var_dump($e);
    // //                                 // die();
    // //                             }
    // //                             //Add booking to the list of existing bookings because we just added it in DB
    // //                             $all_bookings_list[] = $current_booking_id;
    // //                         }

    // //                         // die('aa');
    // //                         $unprocess_booking = false;
    // //                         //Foreach messages
    // //                         foreach ($booking['messages'] as $message) {
    // //                             //Check message to add it or not
    // //                             if (!empty($booking_messages_ids) && in_array($message['message_id'], $booking_messages_ids)) {
    // //                                 continue;
    // //                             } else {
    // //                                 //Send messages in DB
    // //                                 try {
    // //                                     $mess = new BookingMessage;
    // //                                     $mess->booking_id = $current_booking_id;
    // //                                     $mess->message_id = $message['message_id'];

    // //                                     //Check if user or guest
    // //                                     if ($message['from'] == 'user') {
    // //                                         $mess->author = 'host';
    // //                                         $mess->is_read = 1;
    // //                                     } else {
    // //                                         $mess->author = 'guest';
    // //                                         $unprocess_booking = true;
    // //                                     }

    // //                                     $mess->message = $message['message'];
    // //                                     $mess->message_date = $message['created_at'];

    // //                                     $mess->save($db);
    // //                                 } catch (Exception $e) {
    // //                                     // var_dump($e);
    // //                                     // die();
    // //                                 }
    // //                             }
    // //                         }


    // //                         //Un-processed the conversation
    // //                         if (!empty($unprocess_booking)) {
    // //                             $booking_to_update = $db->query("SELECT id FROM bookings WHERE booking_id='$current_booking_id' AND is_processed=1")->fetch(PDO::FETCH_ASSOC);

    // //                             if (!empty($booking_to_update)) {
    // //                                 $id_to_update = $booking_to_update['id'];

    // //                                 $db->query("UPDATE bookings SET is_processed=0 WHERE id=$id_to_update");
    // //                             }
    // //                         }
    // //                     }
    // //                 }
    // //             }
    // //         }
    // //     }

    // //     // $db->query("UPDATE configuration SET sh_cron_in_progress=0 WHERE id=1");

    // //     return true;
    // // }

    /**
     * Get datas for reecall
     * @access_level: 0
     * @param int $unique_reference Unqique reference of item to search
     * @return array List of results
     **/
    public function chatbaseAnnonces($unique_reference)
    {
        $db = \Nx\DI::get('db');

        $unique_reference = (int) $unique_reference;
        $annonce = $db->query("SELECT unique_reference,aprobation_rules,title,type,address,zipcode,city,country,size,floor,building_code,key_box_code,is_elevator,arrival_hour,leaving_hour,early_check_in,early_check_rules,late_check_out,late_check_rules,is_deposit,deposit_rules,deposit_refund,nb_couchages,is_other_equipement,is_other_reglement,extra_prestations,extra_prestations_details,is_self_entry,entry_guide_link,refund_political_link,is_parking,parking_possibilities,is_wifi,wifi_user,wifi_password,is_tv_code,tv_code,is_bags_deposit,bags_deposit_rules,trash_location,equipements_list,consommables_list,reglement_list,minimum_travel_duration,maximum_travel_duration,other_points,free_note,heater_type,heater_tips,coffe_type,is_other_coffe_type
        FROM annonces WHERE unique_reference='$unique_reference' LIMIT 1")->fetch(PDO::FETCH_ASSOC);

        if (empty($annonce)) {
            echo 'Aucune annonce trouvée';
        } else {
            //Rajouter consommables
            $annonce['consommables'] = [];
            $annonce['reglement'] = [];
            $annonce['equipements'] = [];

            if (!empty($annonce['consommables_list'])) {
                $consommables_list = $annonce['consommables_list'];
                $annonce['consommables'] = $db->query("SELECT name_fr as name FROM consommables WHERE id IN ($consommables_list)")->fetchAll(PDO::FETCH_ASSOC);
            }

            //Rajouter consommables
            if (!empty($annonce['reglement_list'])) {
                $consommables_list = $annonce['reglement_list'];
                $annonce['reglement'] = $db->query("SELECT name_fr as name FROM reglement_interieur WHERE id IN ($consommables_list)")->fetchAll(PDO::FETCH_ASSOC);
            }
            //Rajouter equipements
            if (!empty($annonce['equipements_list'])) {
                $equipements_list = $annonce['equipements_list'];
                $annonce['equipements'] = $db->query("SELECT name_fr as name FROM equipements WHERE id IN ($equipements_list)")->fetchAll(PDO::FETCH_ASSOC);
            }

            //Rajouter equipements
            if (!empty($annonce['coffe_type'])) {
                $coffe_type = $annonce['coffe_type'];
                if ($coffe_type == 5) {
                    $annonce['coffe_type'] = $annonce['is_other_coffe_type'];
                } else {
                    $annonce['coffe_type'] = $db->query("SELECT name FROM coffe_types WHERE id='$coffe_type'")->fetch(PDO::FETCH_ASSOC)['name'];
                }
            }

            $annonce['size'] = (int) $annonce['size'];
            $annonce['floor'] = (int) $annonce['floor'];
            $annonce['is_elevator'] = (int) $annonce['is_elevator'];
            $annonce['early_check_in'] = (int) $annonce['early_check_in'];
            $annonce['late_check_out'] = (int) $annonce['late_check_out'];
            $annonce['is_deposit'] = (int) $annonce['is_deposit'];
            $annonce['nb_couchages'] = (int) $annonce['nb_couchages'];
            $annonce['extra_prestations'] = (int) $annonce['extra_prestations'];
            $annonce['is_self_entry'] = (int) $annonce['is_self_entry'];
            $annonce['is_parking'] = (int) $annonce['is_parking'];
            $annonce['is_wifi'] = (int) $annonce['is_wifi'];
            $annonce['is_tv_code'] = (int) $annonce['is_tv_code'];
            $annonce['is_bags_deposit'] = (int) $annonce['is_bags_deposit'];

            $annonce['unique_reference'] = (int) $annonce['unique_reference'];
            $annonce['address'] = $annonce['address'] . ' ' . $annonce['zipcode'] . ' ' . $annonce['city'] . ' ' . $annonce['country'];
            $annonce['size'] = $annonce['size'] . ' mètres carrés';
            $annonce['floor'] = ($annonce['floor'] == 1) ? 'Premier étage' : (($annonce['floor'] == 0) ? 'Rez-de-chaussée' : $annonce['floor'] . 'ème étage');
            $annonce['building_code'] = $annonce['building_code'];
            $annonce['key_box_code'] = $annonce['key_box_code'];
            $annonce['is_elevator'] = (!empty($annonce['is_elevator'])) ? 'Oui' : 'Non';
            $annonce['arrival_hour'] = $annonce['arrival_hour'];
            $annonce['leaving_hour'] = $annonce['leaving_hour'];
            $annonce['early_check_in'] = (!empty($annonce['early_check_in'])) ? 'Oui' : 'Non';
            $annonce['early_check_rules'] = (!empty($annonce['early_check_rules'])) ? $annonce['early_check_rules'] : null;
            $annonce['late_check_out'] = (!empty($annonce['late_check_out'])) ? 'Oui' : 'Non';
            $annonce['late_check_rules'] = (!empty($annonce['late_check_rules'])) ? $annonce['late_check_rules'] : null;
            $annonce['is_deposit'] = (!empty($annonce['is_deposit'])) ? 'Oui' : 'Non';
            $annonce['deposit_rules'] = (!empty($annonce['deposit_rules'])) ? $annonce['deposit_rules'] : null;
            $annonce['deposit_refund'] = (!empty($annonce['deposit_refund'])) ? $annonce['deposit_refund'] : null;
            $annonce['nb_couchages'] = $annonce['nb_couchages'] . ' couchages';
            $annonce['extra_prestations'] = (!empty($annonce['extra_prestations'])) ? 'Oui' : 'Non';
            $annonce['extra_prestations_details'] = (!empty($annonce['extra_prestations_details'])) ? $annonce['extra_prestations_details'] : null;
            $annonce['is_self_entry'] = (!empty($annonce['is_self_entry'])) ? 'Oui' : 'Non';
            $annonce['entry_guide_link'] = (!empty($annonce['entry_guide_link'])) ? $annonce['entry_guide_link'] : null;
            $annonce['refund_political_link'] = (!empty($annonce['refund_political_link'])) ? $annonce['refund_political_link'] : null;
            $annonce['is_parking'] = (!empty($annonce['is_parking'])) ? 'Oui' : 'Non';
            $annonce['parking_possibilities'] = (!empty($annonce['parking_possibilities'])) ? $annonce['parking_possibilities'] : null;
            $annonce['is_wifi'] = (!empty($annonce['is_wifi'])) ? 'Oui' : 'Non';
            $annonce['wifi_user'] = (!empty($annonce['wifi_user'])) ? $annonce['wifi_user'] : null;
            $annonce['wifi_password'] = (!empty($annonce['wifi_password'])) ? $annonce['wifi_password'] : null;
            $annonce['is_tv_code'] = (!empty($annonce['is_tv_code'])) ? 'Oui' : 'Non';
            $annonce['tv_code'] = (!empty($annonce['tv_code'])) ? $annonce['tv_code'] : null;
            $annonce['is_bags_deposit'] = (!empty($annonce['is_bags_deposit'])) ? 'Oui' : 'Non';
            $annonce['bags_deposit_rules'] = (!empty($annonce['bags_deposit_rules'])) ? $annonce['bags_deposit_rules'] : null;
            $annonce['trash_location'] = (!empty($annonce['trash_location'])) ? $annonce['trash_location'] : null;

            unset($annonce['consommables_list']);
            unset($annonce['reglement_list']);
            unset($annonce['equipements_list']);
            unset($annonce['is_other_coffe_type']);
        }

        return $annonce;
    }

    /**
     * Get stats for BO
     * @access_level: 100
     * @return bool Bought or not
     **/
    public function getStatsBO()
    {
        $db = \Nx\DI::get('db');
        $me = \Nx\DI::get('user');


        $platforms_to_deal_with = $me->platforms_to_deal_with ?? 'fr';

        $platforms_array = explode(',', $platforms_to_deal_with);

        // Transformer le tableau en une chaîne de valeurs séparées par des virgules et entourées de guillemets simples
        $platforms = implode("','", $platforms_array);

        $stats = [
            'nb_members' => 0,
            'nb_subscriptions' => 0,
            'members_this_month' => 0,
            'unonboarded' => 0,
            'onboarding' => 0,
            'onboarded' => 0,
            'last_users' => [],
            'last_annonces' => [],
            'total_annonces' => 0,
            'active_annonces' => 0,
            'to_review_annonces' => 0,
            'reviewed_annonces' => 0
        ];

        //Récupération des datas ici
        $users = $db->query("SELECT id,username, email,onboarding,member_until, creation_date, registration_platform FROM user WHERE registration_platform IN ('$platforms') ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

        $counter = 0;
        $max_counter = 5;

        $start_month = date('Y-m-01 00:00:01');
        foreach ($users as $u) {
            $stats['nb_members']++;

            if ($u['creation_date'] >= $start_month) {
                $stats['members_this_month']++;
            }

            if ($u['member_until'] >= date('Y-m-d H:i:s')) {
                $stats['nb_subscriptions']++;
            }

            switch ($u['onboarding']) {
                case '0':
                    $stats['unonboarded']++;
                    break;
                case '1':
                    $stats['onboarding']++;
                    break;
                case '2':
                    $stats['onboarded']++;
                    break;
            }

            if ($counter < $max_counter) {
                array_push($stats['last_users'], $u);
            }
            $counter++;
        }

        $annonces = $db->query("SELECT id, unique_id, title, username, to_review, is_reviewed_by_agent, deleted, platform_lang FROM annonces_list WHERE platform_lang IN ('$platforms') ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

        $counter_a = 0;
        $max_counter_a = 5;

        foreach ($annonces as $a) {

            $stats['total_annonces']++;

            if (empty($a['deleted'])) {
                $stats['active_annonces']++;
            }

            if (!empty($a['is_reviewed_by_agent']) && empty($a['deleted'])) {
                $stats['reviewed_annonces']++;
            }

            if (!empty($a['to_review']) && empty($a['deleted'])) {
                $stats['to_review_annonces']++;
            }

            if ($counter_a < $max_counter_a) {
                array_push($stats['last_annonces'], $a);
            }

            $counter_a++;
        }


        $stats['last_7_days_messages'] = $db->query("SELECT count(bm.id) as nb, bm.read_by, u.username FROM `bookings_messages` bm join user u on u.id=bm.read_by WHERE bm.read_by>1 AND bm.message_date>DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY bm.read_by ORDER BY nb DESC")->fetchAll(PDO::FETCH_ASSOC);

        $stats['this_month_messages'] = $db->query("SELECT count(bm.id) as nb, bm.read_by, u.username FROM `bookings_messages` bm join user u on u.id=bm.read_by WHERE bm.read_by>1 AND bm.message_date>DATE_FORMAT(NOW(), '%Y-%m-01 00:00:01') GROUP BY bm.read_by ORDER BY nb DESC")->fetchAll(PDO::FETCH_ASSOC);

        return $stats;
    }


    /**
     * Test Endpoint
     * @access_level: 0
     * @return bool Bought or not
     **/
    public function testAppup()
    {
        // $db = \Nx\DI::get('db');

        // $limit_date = date('Y-m-d', strtotime('-1 month'));


        // $users = $db->query("SELECT email, member_until FROM user WHERE member_until<'$limit_date'")->fetchAll(PDO::FETCH_ASSOC);

        // foreach ($users as $user) {

        //     $brevo_list_id = 13;

        //     //Add mail to good Brevo list
        //     if (!empty($brevo_list_id)) {
        //         APPUP::addToBrevoList($brevo_list_id, $user['email']);
        //     }
        // }

        return true;
    }

    // /**
    //  * SH Cron
    //  * @access_level: 0
    //  * @param string $token token for secure call
    //  * @return bool Bought or not
    //  **/
    // public function superhoteFinal($token)
    // {
    //     $db = \Nx\DI::get('db');
    //     $current_channel_id = 2;

    //     if ($token != '9sLs|Ijw+yxs9}kn') {
    //         throw new Exception("Appup invalid token", 90000);
    //     }

    //     //Check if cron is in progress
    //     $config = $db->query("SELECT sh_bearer,sh_cron_in_progress FROM configuration WHERE id=1")->fetch(PDO::FETCH_ASSOC);

    //     // //If cron is in progress, we stop the process
    //     // if (!empty($config['sh_cron_in_progress'])) {
    //     //     sleep(30);

    //     //     $config = $db->query("SELECT sh_bearer,sh_cron_in_progress FROM configuration WHERE id=1")->fetch(PDO::FETCH_ASSOC);
    //     //     if (!empty($config['sh_cron_in_progress'])) {
    //     //         throw new Exception("Cron is actually in progress, try again later", 90001);
    //     //     }
    //     // }

    //     //If we can survive here, we set the cron in progress to 1
    //     // $db->query("UPDATE configuration SET sh_cron_in_progress=1 WHERE id=1");

    //     //Get users concerned by the cron (active, subscription ok etc...)
    //     $sh_users = $db->query("SELECT u.id,u.unique_id,u.username, GROUP_CONCAT(b.booking_id) as all_bookings_ids FROM user u left join bookings b on b.user_unique_id=u.unique_id WHERE u.channel_manager_used=$current_channel_id AND u.deleted=0 AND member_until>='$now' GROUP BY u.id ORDER BY u.id DESC")->fetchAll(PDO::FETCH_ASSOC);

    //     if (!empty($sh_users)) {

    //         $users_ids = [];
    //         $all_bookings_list = [];
    //         foreach ($sh_users as $user) {
    //             if (!empty($user['all_bookings_ids'])) {
    //                 $user['all_bookings_ids'] = substr($user['all_bookings_ids'], 0, -1);
    //                 array_push($all_bookings_list, $user['all_bookings_ids']);
    //             }
    //             array_push($users_ids, $user['id']);
    //         }

    //         $users_ids_list = implode(',', $users_ids);

    //         $full_bookings_list_array = [];
    //         $booking_messages_ids = [];
    //         if (!empty($all_bookings_list)) {
    //             $full_bookings_list_array = explode(',', $all_bookings_list[0]);

    //             $booking_messages_ids = $db->query("SELECT message_id FROM bookings_messages WHERE booking_id IN ($all_bookings_list[0]) ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN);
    //         }

    //         //Start SH calls
    //         $bearer_header = 'Authorization:Bearer ' . $config['sh_bearer'];

    //         $sh_messages = APPUP::shCurl('messagesnew?limit=100', $bearer_header);

    //         if ($sh_messages == 'Token has expired') {
    //             throw new Exception("SH B-Token expired", 90004);
    //         }

    //         if (empty($sh_messages)) {
    //             // $db->query("UPDATE configuration SET sh_cron_in_progress=0 WHERE id=1");
    //             throw new Exception("No messages from SH", 90002);
    //         } else {

    //             //Get annonces to check
    //             $annonces_to_check = $db->query("SELECT a.channel_item_id FROM annonces a JOIN user u on u.id IN ($users_ids_list) AND u.unique_id=a.user_unique_id WHERE a.channel_item_id IS NOT NULL AND a.deleted=0")->fetchAll(PDO::FETCH_ASSOC);

    //             if (!empty($annonces_to_check)) {

    //                 $allowed_rental_ids = [];
    //                 foreach ($annonces_to_check as $annonce) {
    //                     array_push($allowed_rental_ids, $annonce['channel_item_id']);
    //                 }


    //                 //Handle booking information
    //                 foreach ($sh_messages['bookings'] as $booking) {

    //                     //If the parsed booking is in our properties, we can continue
    //                     if (in_array($booking['rental_id'], $allowed_rental_ids)) {

    //                         $current_booking_id = $booking['booking_id'];

    //                         //If I don't already have the booking

    //                         // var_dump($current_booking_id);
    //                         // var_dump($full_bookings_list_array);
    //                         // die();
    //                         if (!in_array($current_booking_id, $full_bookings_list_array)) {
    //                             try {
    //                                 //Send bookings in DB
    //                                 $bk = new Booking;
    //                                 $bk->user_unique_id = $this->unique_id;
    //                                 $bk->channel_id = $this->channel_manager_used;
    //                                 $bk->property_id = $booking['rental_id'];
    //                                 $bk->booking_id = $current_booking_id;
    //                                 $bk->booking_start_date = $booking['checking'];
    //                                 $bk->booking_end_date = $booking['checkout'];
    //                                 $bk->first_name = $booking['guest_first_name'];
    //                                 $bk->last_name = $booking['guest_last_name'];
    //                                 $bk->phone = $booking['guest_phone'];
    //                                 $bk->platform = $booking['channel_name'];
    //                                 $bk->save($db);
    //                             } catch (Exception $e) {
    //                                 // var_dump($e);
    //                                 // die();
    //                             }
    //                             //Add booking to the list of existing bookings because we just added it in DB
    //                             $all_bookings_list[] = $current_booking_id;
    //                         }


    //                         //Get  messages du current booking
    //                         $booking_messages_ids = $db->query("SELECT message_id FROM bookings_messages WHERE booking_id='$current_booking_id' ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN);

    //                         $booking_messages = APPUP::shCurl('bookings/' . $current_booking_id . '/messages', $bearer_header);

    //                         $unprocess_booking = false;


    //                         //Foreach messages
    //                         foreach ($booking_messages as $message) {
    //                             //Check message to add it or not
    //                             if (!empty($booking_messages_ids) && in_array($message['message_id'], $booking_messages_ids)) {
    //                                 continue;
    //                             } else {
    //                                 // $params = [
    //                                 //     'booking_id' => $current_booking_id,
    //                                 //     'message_id' => $message['message_id'],
    //                                 //     'message' => $message['message'],
    //                                 //     'message_date' => $message['created_at'],
    //                                 // ];

    //                                 // if ($message['from'] == 'user') {
    //                                 //     $params['author'] = 'host';
    //                                 //     $params['is_read'] = 1;
    //                                 // } else {
    //                                 //     $params['author'] = 'guest';
    //                                 //     $params['is_read'] = 0;
    //                                 //     $unprocess_booking = true;
    //                                 // }
    //                                 // var_dump($params);
    //                                 // die();


    //                                 //                                     try {
    //                                 // $db->query("INSERT INTO bookings_messages (booking_id, message_id, author, message, message_date) VALUES('1233', '1233', 'host', '1233', '2024-01-01 00:00:01')");
    //                                 //                                     //     BookingMessage::_nx_create($params, $db);
    //                                 //                                     } catch (Exception $e) {
    //                                 //                                         var_dump($e);
    //                                 //                                         die();
    //                                 //                                     }


    //                                 //                                     die('OLGOUDE');
    //                                 //                                     //Send messages in DB

    //                                 try {
    //                                     $mess = new BookingMessage;
    //                                     $mess->booking_id = $current_booking_id;
    //                                     $mess->message_id = $message['message_id'];

    //                                     //Check if user or guest
    //                                     if ($message['from'] == 'user') {
    //                                         $mess->author = 'host';
    //                                         $mess->is_read = 1;
    //                                     } else {
    //                                         $mess->author = 'guest';
    //                                         $unprocess_booking = true;
    //                                     }

    //                                     $mess->message = $message['message'];
    //                                     $mess->message_date = $message['created_at'];

    //                                     $mess->save($db);
    //                                     sleep(1);
    //                                 } catch (Exception $e) {
    //                                     var_dump($e);
    //                                     die();
    //                                 }
    //                             }
    //                         }

    //                         // //Un-processed the conversation
    //                         // if (!empty($unprocess_booking)) {
    //                         //     $booking_to_update = $db->query("SELECT id FROM bookings WHERE booking_id='$current_booking_id' AND is_processed=1")->fetch(PDO::FETCH_ASSOC);

    //                         //     if (!empty($booking_to_update)) {
    //                         //         $id_to_update = $booking_to_update['id'];

    //                         //         $db->query("UPDATE bookings SET is_processed=0 WHERE id=$id_to_update");
    //                         //     }
    //                         // }
    //                     }
    //                 }
    //             }
    //         }
    //     }

    //     // $db->query("UPDATE configuration SET sh_cron_in_progress=0 WHERE id=1");

    //     return true;
    // }

    /**
     * Get datas for chrome extension
     * @access_level: 50
     * @param string $platform_reference Reference
     * @param string $destination_type Environnement d'utilisation
     * @return array List of results
     **/
    public function getChromeExtInfos($platform_reference, $destination_type = null)
    {
        $db = \Nx\DI::get('db');
        $me = \Nx\DI::get('user');

        $start_string = substr($platform_reference, 0, 5);
        if ($start_string == 'uuid_') {
            $unique_ref = explode('_', $platform_reference)[1];
            $compReq = "unique_reference='$unique_ref'";
        } else {
            $compReq = "platform_reference='$platform_reference'";
        }

        if ($me->id != $this->id) {
            throw new Exception("Merci de te connecter avec le bon compte associé au bon id dans l'url", 40903);
        }

        if ($me->access_level < 50) {
            throw new Exception("Accès refusé.", 40904);
        }

        $annonce = $db->query("SELECT unique_id,unique_reference,aprobation_rules,title,type,address,zipcode,city,country,size,floor,building_code,key_box_code,is_elevator,arrival_hour,leaving_hour,early_check_in,early_check_rules,late_check_out,late_check_rules,is_deposit,deposit_rules,deposit_refund,nb_couchages,is_other_equipement,is_other_reglement,extra_prestations,extra_prestations_details,is_self_entry,entry_guide_link,refund_political_link,is_parking,parking_possibilities,is_wifi,wifi_user,wifi_password,is_tv_code,tv_code,is_bags_deposit,bags_deposit_rules,trash_location,equipements_list,consommables_list,reglement_list,minimum_travel_duration,maximum_travel_duration,other_points,free_note,heater_type,
            is_other_clim,
            is_other_electric_dash,
            is_other_poi_around,
            is_other_tv_more_chanels,
            average_ttt,
            have_fan,
            bike_room_details,
            video_check_in,
            shop_link,
            recurring_answers
        FROM annonces WHERE $compReq LIMIT 1")->fetch(PDO::FETCH_ASSOC);

        if (empty($annonce)) {
            return [];
        } else {
            //Rajouter consommables
            $annonce['consommables'] = [];
            $annonce['reglement'] = [];
            $annonce['equipements'] = [];

            if (!empty($annonce['consommables_list'])) {
                $consommables_list = $annonce['consommables_list'];
                $annonce['consommables'] = $db->query("SELECT name_fr as name FROM consommables WHERE id IN ($consommables_list)")->fetchAll(PDO::FETCH_ASSOC);
            }

            //Rajouter consommables
            if (!empty($annonce['reglement_list'])) {
                $consommables_list = $annonce['reglement_list'];
                $annonce['reglement'] = $db->query("SELECT name_fr as name FROM reglement_interieur WHERE id IN ($consommables_list)")->fetchAll(PDO::FETCH_ASSOC);
            }
            //Rajouter equipements
            if (!empty($annonce['equipements_list'])) {
                $equipements_list = $annonce['equipements_list'];
                $annonce['equipements'] = $db->query("SELECT name_fr as name FROM equipements WHERE id IN ($equipements_list)")->fetchAll(PDO::FETCH_ASSOC);
            }

            $annonce['size'] = (int) $annonce['size'];
            $annonce['floor'] = (int) $annonce['floor'];
            $annonce['is_elevator'] = (int) $annonce['is_elevator'];
            $annonce['early_check_in'] = (int) $annonce['early_check_in'];
            $annonce['late_check_out'] = (int) $annonce['late_check_out'];
            $annonce['is_deposit'] = (int) $annonce['is_deposit'];
            $annonce['nb_couchages'] = (int) $annonce['nb_couchages'];
            $annonce['extra_prestations'] = (int) $annonce['extra_prestations'];
            $annonce['is_self_entry'] = (int) $annonce['is_self_entry'];
            $annonce['is_parking'] = (int) $annonce['is_parking'];
            $annonce['is_wifi'] = (int) $annonce['is_wifi'];
            $annonce['is_tv_code'] = (int) $annonce['is_tv_code'];
            $annonce['is_bags_deposit'] = (int) $annonce['is_bags_deposit'];

            $annonce['unique_id'] = $annonce['unique_id'];
            $annonce['unique_reference'] = (int) $annonce['unique_reference'];
            $annonce['address'] = $annonce['address'] . ' ' . $annonce['zipcode'] . ' ' . $annonce['city'] . ' ' . $annonce['country'];
            $annonce['size'] = $annonce['size'] . ' mètres carrés';
            $annonce['floor'] = ($annonce['floor'] == 1) ? 'Premier étage' : (($annonce['floor'] == 0) ? 'Rez-de-chaussée' : $annonce['floor'] . 'ème étage');
            $annonce['building_code'] = $annonce['building_code'];
            $annonce['key_box_code'] = $annonce['key_box_code'];
            $annonce['is_elevator'] = (!empty($annonce['is_elevator'])) ? 'Oui' : 'Non';
            $annonce['arrival_hour'] = $annonce['arrival_hour'];
            $annonce['leaving_hour'] = $annonce['leaving_hour'];
            $annonce['early_check_in'] = (!empty($annonce['early_check_in'])) ? 'Oui' : 'Non';
            $annonce['early_check_rules'] = (!empty($annonce['early_check_rules'])) ? $annonce['early_check_rules'] : null;
            $annonce['late_check_out'] = (!empty($annonce['late_check_out'])) ? 'Oui' : 'Non';
            $annonce['late_check_rules'] = (!empty($annonce['late_check_rules'])) ? $annonce['late_check_rules'] : null;
            $annonce['is_deposit'] = (!empty($annonce['is_deposit'])) ? 'Oui' : 'Non';
            $annonce['deposit_rules'] = (!empty($annonce['deposit_rules'])) ? $annonce['deposit_rules'] : null;
            $annonce['deposit_refund'] = (!empty($annonce['deposit_refund'])) ? $annonce['deposit_refund'] : null;
            $annonce['nb_couchages'] = $annonce['nb_couchages'] . ' couchages';
            $annonce['extra_prestations'] = (!empty($annonce['extra_prestations'])) ? 'Oui' : 'Non';
            $annonce['extra_prestations_details'] = (!empty($annonce['extra_prestations_details'])) ? $annonce['extra_prestations_details'] : null;
            $annonce['is_self_entry'] = (!empty($annonce['is_self_entry'])) ? 'Oui' : 'Non';
            $annonce['entry_guide_link'] = (!empty($annonce['entry_guide_link'])) ? $annonce['entry_guide_link'] : null;
            $annonce['refund_political_link'] = (!empty($annonce['refund_political_link'])) ? $annonce['refund_political_link'] : null;
            $annonce['is_parking'] = (!empty($annonce['is_parking'])) ? 'Oui' : 'Non';
            $annonce['parking_possibilities'] = (!empty($annonce['parking_possibilities'])) ? $annonce['parking_possibilities'] : null;
            $annonce['is_wifi'] = (!empty($annonce['is_wifi'])) ? 'Oui' : 'Non';
            $annonce['wifi_user'] = (!empty($annonce['wifi_user'])) ? $annonce['wifi_user'] : null;
            $annonce['wifi_password'] = (!empty($annonce['wifi_password'])) ? $annonce['wifi_password'] : null;
            $annonce['is_tv_code'] = (!empty($annonce['is_tv_code'])) ? 'Oui' : 'Non';
            $annonce['tv_code'] = (!empty($annonce['tv_code'])) ? $annonce['tv_code'] : null;
            $annonce['is_bags_deposit'] = (!empty($annonce['is_bags_deposit'])) ? 'Oui' : 'Non';
            $annonce['bags_deposit_rules'] = (!empty($annonce['bags_deposit_rules'])) ? $annonce['bags_deposit_rules'] : null;
            $annonce['trash_location'] = (!empty($annonce['trash_location'])) ? $annonce['trash_location'] : null;

            unset($annonce['consommables_list']);
            unset($annonce['reglement_list']);
            unset($annonce['equipements_list']);

            if ($destination_type != 'chrome') {
                unset($annonce['key_box_code']);
            }
        }

        return $annonce;
    }

    /**
     * Stats counter
     * @access_level: 10
     * @param string $period period wished
     * @return array List of results
     **/
    public function statsCounter($period)
    {
        $db = \Nx\DI::get('db');


        $user_unique_id = $this->unique_id;
        $get_annonces_id = $db->query("SELECT GROUP_CONCAT(id) as annonces_list FROM annonces WHERE user_unique_id='$user_unique_id'")->fetch(PDO::FETCH_ASSOC);

        $annonces_list = $get_annonces_id['annonces_list'];

        switch ($period) {
            case 'daily':
                $real_period = date('Y-m-d');
                break;
            case 'weekly':
                $current_date = date('Y-m-d');
                $real_period = date('Y-m-d', strtotime('monday this week', strtotime($current_date)));
                break;
            case 'monthly':
                $real_period = date('Y-m-01');
                break;

            case 'all_time':
                $real_period = '2023-01-01';
                break;
            default:
                throw new Exception("Periode incorrecte", 40530);
                break;
        }

        $get_stats = $db->query("SELECT
    COUNT(`ast`.`id`) AS `counter`,
    `ast`.`annonce_id` AS `annonce_id`,
    `a`.`unique_id` AS `unique_id`,
    `a`.`title` AS `title`,
    `a`.`user_unique_id` AS `user_unique_id`,
    CEIL(SUM(
        (
            CASE WHEN(`ast`.`type` = 'message' and ast.creation_date>='" . $real_period . "') THEN 1 ELSE 0
        END
    ) * 1.2)
) AS `message_count`,
CEIL(SUM(
    (
        CASE WHEN(`ast`.`type` = 'call' and ast.creation_date>='" . $real_period . "') THEN 1 ELSE 0
    END
) * 1.2)
) AS `call_count`,
SUM(
    (
        CASE WHEN(`ast`.`type` = 'event' and ast.creation_date>='" . $real_period . "') THEN 1 ELSE 0
    END
)
) AS `event_count`
FROM
    (
        `annonces_stats` `ast`
    JOIN `annonces` `a` ON
        ((`a`.`id` = `ast`.`annonce_id`))
    )
WHERE 
ast.creation_date>='" . $real_period . "' and ast.annonce_id IN ($annonces_list)
GROUP BY
    `ast`.`annonce_id`
ORDER BY
    COUNT(`ast`.`id`)
DESC")->fetchAll(PDO::FETCH_ASSOC);

        if (empty($get_stats)) {
            return [];
        }

        return $get_stats;
    }


    /**
     * Stats agents
     * @access_level: 100
     * @param string $period period wished
     * @return array List of results
     **/
    public function statsAgents($period)
    {
        $db = \Nx\DI::get('db');

        switch ($period) {
            case 'daily':
                $real_period = date('Y-m-d');
                break;
            case 'weekly':
                $current_date = date('Y-m-d');
                $real_period = date('Y-m-d', strtotime('monday this week', strtotime($current_date)));
                break;
            case 'monthly':
                $real_period = date('Y-m-01');
                break;

            case 'all_time':
                $real_period = '2023-01-01';
                break;
            default:
                throw new Exception("Periode incorrecte", 40530);
                break;
        }

        $get_stats = $db->query("SELECT count(ast.id) AS nb_items, ast.user_id, u.username FROM `annonces_stats` ast join user u on u.id=ast.user_id WHERE ast.creation_date>='" . $real_period . "' GROUP BY ast.user_id ORDER BY count(ast.id) DESC")->fetchAll(PDO::FETCH_ASSOC);

        if (empty($get_stats)) {
            return [];
        }

        return $get_stats;
    }

    /**
     * update Tickets UUID
     * @access_level: 100
     * @return array List of results
     **/
    public function updateTicketsUUID()
    {
        $db = \Nx\DI::get('db');

        $t_list = $db->query("SELECT id FROM guide_logs")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($t_list as $t) {
            $t_id = $t['id'];

            $unique_id = APPUP::generateUUIDSafe();

            $db->query("UPDATE guide_logs SET unique_id='$unique_id' WHERE id=$t_id");
        }

        return true;
    }

    /**
     * update Tickets UUID
     * @access_level: 100
     * @return array List of results
     **/
    public function updateUserAnnoncesUUID()
    {
        $db = \Nx\DI::get('db');

        $user_unique_id = $this->unique_id;

        $annonces_list = $db->query("SELECT id,unique_id FROM annonces WHERE user_unique_id='$user_unique_id'")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($annonces_list)) {
            foreach ($annonces_list as $annonce) {
                $new_unique_id = APPUP::generateUUIDSafe();
                $current_id = $annonce['id'];
                $current_unique_id = $annonce['unique_id'];

                $db->query("UPDATE annonces SET unique_id='$new_unique_id' WHERE id='$current_id'");
                $db->query("UPDATE guide_logs SET annonce_unique_id='$new_unique_id' WHERE annonce_unique_id='$current_unique_id'");
            }
        }

        return true;
    }


    /**
     * Search booking with phone
     * @access_level: 0
     * @param string $phone phone to search
     * @return array List of results
     **/
    public function PearlSearchPhone($phone)
    {
        return [];
        $phone = str_replace('+', '', $phone);
        $phone = str_replace(' ', '', $phone);

        $db = \Nx\DI::get('db');

        $date = date('Y-m-d');
        $start_date_limit =  date('Y-m-d 00:00:00', strtotime($date . ' -10 days'));

        $get_booking = $db->query("SELECT * FROM bookings WHERE phone LIKE '%$phone%' AND booking_start_date>='$start_date_limit'")->fetchAll(PDO::FETCH_ASSOC);


        if (!empty($get_booking)) {
            $booking = $get_booking[0];

            $property_id = $booking['property_id'];

            $annonce = $db->query("SELECT unique_id,unique_reference,aprobation_rules,title,type,address,zipcode,city,country,size,floor,building_code,key_box_code,is_elevator,arrival_hour,leaving_hour,early_check_in,early_check_rules,late_check_out,late_check_rules,is_deposit,deposit_rules,deposit_refund,nb_couchages,is_other_equipement,is_other_reglement,extra_prestations,extra_prestations_details,is_self_entry,entry_guide_link,refund_political_link,is_parking,parking_possibilities,is_wifi,wifi_user,wifi_password,is_tv_code,tv_code,is_bags_deposit,bags_deposit_rules,trash_location,equipements_list,consommables_list,reglement_list,minimum_travel_duration,maximum_travel_duration,other_points,free_note,heater_type,is_other_clim,is_other_electric_dash,is_other_poi_around,is_other_tv_more_chanels,average_ttt,have_fan,bike_room_details,video_check_in,shop_link,recurring_answers FROM annonces WHERE channel_item_id='$property_id'")->fetch(PDO::FETCH_ASSOC);

            if (empty($annonce)) {
                echo 'Réservation non trouvée.';
                die();
            } else {
                //Rajouter consommables
                $annonce['consommables'] = [];
                $annonce['reglement'] = [];
                $annonce['equipements'] = [];

                if (!empty($annonce['consommables_list'])) {
                    $consommables_list = $annonce['consommables_list'];
                    $annonce['consommables'] = $db->query("SELECT name_fr as name FROM consommables WHERE id IN ($consommables_list)")->fetchAll(PDO::FETCH_ASSOC);
                }

                //Rajouter consommables
                if (!empty($annonce['reglement_list'])) {
                    $consommables_list = $annonce['reglement_list'];
                    $annonce['reglement'] = $db->query("SELECT name_fr as name FROM reglement_interieur WHERE id IN ($consommables_list)")->fetchAll(PDO::FETCH_ASSOC);
                }
                //Rajouter equipements
                if (!empty($annonce['equipements_list'])) {
                    $equipements_list = $annonce['equipements_list'];
                    $annonce['equipements'] = $db->query("SELECT name_fr as name FROM equipements WHERE id IN ($equipements_list)")->fetchAll(PDO::FETCH_ASSOC);
                }

                $annonce['size'] = (int) $annonce['size'];
                $annonce['floor'] = (int) $annonce['floor'];
                $annonce['is_elevator'] = (int) $annonce['is_elevator'];
                $annonce['early_check_in'] = (int) $annonce['early_check_in'];
                $annonce['late_check_out'] = (int) $annonce['late_check_out'];
                $annonce['is_deposit'] = (int) $annonce['is_deposit'];
                $annonce['nb_couchages'] = (int) $annonce['nb_couchages'];
                $annonce['extra_prestations'] = (int) $annonce['extra_prestations'];
                $annonce['is_self_entry'] = (int) $annonce['is_self_entry'];
                $annonce['is_parking'] = (int) $annonce['is_parking'];
                $annonce['is_wifi'] = (int) $annonce['is_wifi'];
                $annonce['is_tv_code'] = (int) $annonce['is_tv_code'];
                $annonce['is_bags_deposit'] = (int) $annonce['is_bags_deposit'];

                $annonce['unique_id'] = $annonce['unique_id'];
                $annonce['unique_reference'] = (int) $annonce['unique_reference'];
                $annonce['address'] = $annonce['address'] . ' ' . $annonce['zipcode'] . ' ' . $annonce['city'] . ' ' . $annonce['country'];
                $annonce['size'] = $annonce['size'] . ' mètres carrés';
                $annonce['floor'] = ($annonce['floor'] == 1) ? 'Premier étage' : (($annonce['floor'] == 0) ? 'Rez-de-chaussée' : $annonce['floor'] . 'ème étage');
                $annonce['building_code'] = $annonce['building_code'];
                $annonce['key_box_code'] = $annonce['key_box_code'];
                $annonce['is_elevator'] = (!empty($annonce['is_elevator'])) ? 'Oui' : 'Non';
                $annonce['arrival_hour'] = $annonce['arrival_hour'];
                $annonce['leaving_hour'] = $annonce['leaving_hour'];
                $annonce['early_check_in'] = (!empty($annonce['early_check_in'])) ? 'Oui' : 'Non';
                $annonce['early_check_rules'] = (!empty($annonce['early_check_rules'])) ? $annonce['early_check_rules'] : null;
                $annonce['late_check_out'] = (!empty($annonce['late_check_out'])) ? 'Oui' : 'Non';
                $annonce['late_check_rules'] = (!empty($annonce['late_check_rules'])) ? $annonce['late_check_rules'] : null;
                $annonce['is_deposit'] = (!empty($annonce['is_deposit'])) ? 'Oui' : 'Non';
                $annonce['deposit_rules'] = (!empty($annonce['deposit_rules'])) ? $annonce['deposit_rules'] : null;
                $annonce['deposit_refund'] = (!empty($annonce['deposit_refund'])) ? $annonce['deposit_refund'] : null;
                $annonce['nb_couchages'] = $annonce['nb_couchages'] . ' couchages';
                $annonce['extra_prestations'] = (!empty($annonce['extra_prestations'])) ? 'Oui' : 'Non';
                $annonce['extra_prestations_details'] = (!empty($annonce['extra_prestations_details'])) ? $annonce['extra_prestations_details'] : null;
                $annonce['is_self_entry'] = (!empty($annonce['is_self_entry'])) ? 'Oui' : 'Non';
                $annonce['entry_guide_link'] = (!empty($annonce['entry_guide_link'])) ? $annonce['entry_guide_link'] : null;
                $annonce['refund_political_link'] = (!empty($annonce['refund_political_link'])) ? $annonce['refund_political_link'] : null;
                $annonce['is_parking'] = (!empty($annonce['is_parking'])) ? 'Oui' : 'Non';
                $annonce['parking_possibilities'] = (!empty($annonce['parking_possibilities'])) ? $annonce['parking_possibilities'] : null;
                $annonce['is_wifi'] = (!empty($annonce['is_wifi'])) ? 'Oui' : 'Non';
                $annonce['wifi_user'] = (!empty($annonce['wifi_user'])) ? $annonce['wifi_user'] : null;
                $annonce['wifi_password'] = (!empty($annonce['wifi_password'])) ? $annonce['wifi_password'] : null;
                $annonce['is_tv_code'] = (!empty($annonce['is_tv_code'])) ? 'Oui' : 'Non';
                $annonce['tv_code'] = (!empty($annonce['tv_code'])) ? $annonce['tv_code'] : null;
                $annonce['is_bags_deposit'] = (!empty($annonce['is_bags_deposit'])) ? 'Oui' : 'Non';
                $annonce['bags_deposit_rules'] = (!empty($annonce['bags_deposit_rules'])) ? $annonce['bags_deposit_rules'] : null;
                $annonce['trash_location'] = (!empty($annonce['trash_location'])) ? $annonce['trash_location'] : null;

                unset($annonce['consommables_list']);
                unset($annonce['reglement_list']);
                unset($annonce['equipements_list']);

                // if ($destination_type != 'chrome') {
                unset($annonce['key_box_code']);
                unset($annonce['building_code']);
                // }

                return $annonce;
            }
        }

        echo 'Réservation non trouvée.';
        die();
    }

    /**
     * Search booking with unique_id
     * @access_level: 0
     * @param string $unique_id Unique ID to search
     * @return array List of results
     **/
    public function PearlSearchProperty($unique_id)
    {

        $db = \Nx\DI::get('db');

        $annonce = $db->query("SELECT unique_id,unique_reference,aprobation_rules,title,type,address,zipcode,city,country,size,floor,building_code,key_box_code,is_elevator,arrival_hour,leaving_hour,early_check_in,early_check_rules,late_check_out,late_check_rules,is_deposit,deposit_rules,deposit_refund,nb_couchages,is_other_equipement,is_other_reglement,extra_prestations,extra_prestations_details,is_self_entry,entry_guide_link,refund_political_link,is_parking,parking_possibilities,is_wifi,wifi_user,wifi_password,is_tv_code,tv_code,is_bags_deposit,bags_deposit_rules,trash_location,equipements_list,consommables_list,reglement_list,minimum_travel_duration,maximum_travel_duration,other_points,free_note,heater_type,is_other_clim,is_other_electric_dash,is_other_poi_around,is_other_tv_more_chanels,average_ttt,have_fan,bike_room_details,video_check_in,shop_link,recurring_answers FROM annonces WHERE unique_id='$unique_id'")->fetch(PDO::FETCH_ASSOC);

        if (empty($annonce)) {
            echo 'Réservation non trouvée.';
            die();
        } else {
            //Rajouter consommables
            $annonce['consommables'] = [];
            $annonce['reglement'] = [];
            $annonce['equipements'] = [];

            if (!empty($annonce['consommables_list'])) {
                $consommables_list = $annonce['consommables_list'];
                $annonce['consommables'] = $db->query("SELECT name_fr as name FROM consommables WHERE id IN ($consommables_list)")->fetchAll(PDO::FETCH_ASSOC);
            }

            //Rajouter consommables
            if (!empty($annonce['reglement_list'])) {
                $consommables_list = $annonce['reglement_list'];
                $annonce['reglement'] = $db->query("SELECT name_fr as name FROM reglement_interieur WHERE id IN ($consommables_list)")->fetchAll(PDO::FETCH_ASSOC);
            }
            //Rajouter equipements
            if (!empty($annonce['equipements_list'])) {
                $equipements_list = $annonce['equipements_list'];
                $annonce['equipements'] = $db->query("SELECT name_fr as name FROM equipements WHERE id IN ($equipements_list)")->fetchAll(PDO::FETCH_ASSOC);
            }

            $annonce['size'] = (int) $annonce['size'];
            $annonce['floor'] = (int) $annonce['floor'];
            $annonce['is_elevator'] = (int) $annonce['is_elevator'];
            $annonce['early_check_in'] = (int) $annonce['early_check_in'];
            $annonce['late_check_out'] = (int) $annonce['late_check_out'];
            $annonce['is_deposit'] = (int) $annonce['is_deposit'];
            $annonce['nb_couchages'] = (int) $annonce['nb_couchages'];
            $annonce['extra_prestations'] = (int) $annonce['extra_prestations'];
            $annonce['is_self_entry'] = (int) $annonce['is_self_entry'];
            $annonce['is_parking'] = (int) $annonce['is_parking'];
            $annonce['is_wifi'] = (int) $annonce['is_wifi'];
            $annonce['is_tv_code'] = (int) $annonce['is_tv_code'];
            $annonce['is_bags_deposit'] = (int) $annonce['is_bags_deposit'];

            $annonce['unique_id'] = $annonce['unique_id'];
            $annonce['unique_reference'] = (int) $annonce['unique_reference'];
            $annonce['address'] = $annonce['address'] . ' ' . $annonce['zipcode'] . ' ' . $annonce['city'] . ' ' . $annonce['country'];
            $annonce['size'] = $annonce['size'] . ' mètres carrés';
            $annonce['floor'] = ($annonce['floor'] == 1) ? 'Premier étage' : (($annonce['floor'] == 0) ? 'Rez-de-chaussée' : $annonce['floor'] . 'ème étage');
            $annonce['building_code'] = $annonce['building_code'];
            $annonce['key_box_code'] = $annonce['key_box_code'];
            $annonce['is_elevator'] = (!empty($annonce['is_elevator'])) ? 'Oui' : 'Non';
            $annonce['arrival_hour'] = $annonce['arrival_hour'];
            $annonce['leaving_hour'] = $annonce['leaving_hour'];
            $annonce['early_check_in'] = (!empty($annonce['early_check_in'])) ? 'Oui' : 'Non';
            $annonce['early_check_rules'] = (!empty($annonce['early_check_rules'])) ? $annonce['early_check_rules'] : null;
            $annonce['late_check_out'] = (!empty($annonce['late_check_out'])) ? 'Oui' : 'Non';
            $annonce['late_check_rules'] = (!empty($annonce['late_check_rules'])) ? $annonce['late_check_rules'] : null;
            $annonce['is_deposit'] = (!empty($annonce['is_deposit'])) ? 'Oui' : 'Non';
            $annonce['deposit_rules'] = (!empty($annonce['deposit_rules'])) ? $annonce['deposit_rules'] : null;
            $annonce['deposit_refund'] = (!empty($annonce['deposit_refund'])) ? $annonce['deposit_refund'] : null;
            $annonce['nb_couchages'] = $annonce['nb_couchages'] . ' couchages';
            $annonce['extra_prestations'] = (!empty($annonce['extra_prestations'])) ? 'Oui' : 'Non';
            $annonce['extra_prestations_details'] = (!empty($annonce['extra_prestations_details'])) ? $annonce['extra_prestations_details'] : null;
            $annonce['is_self_entry'] = (!empty($annonce['is_self_entry'])) ? 'Oui' : 'Non';
            $annonce['entry_guide_link'] = (!empty($annonce['entry_guide_link'])) ? $annonce['entry_guide_link'] : null;
            $annonce['refund_political_link'] = (!empty($annonce['refund_political_link'])) ? $annonce['refund_political_link'] : null;
            $annonce['is_parking'] = (!empty($annonce['is_parking'])) ? 'Oui' : 'Non';
            $annonce['parking_possibilities'] = (!empty($annonce['parking_possibilities'])) ? $annonce['parking_possibilities'] : null;
            $annonce['is_wifi'] = (!empty($annonce['is_wifi'])) ? 'Oui' : 'Non';
            $annonce['wifi_user'] = (!empty($annonce['wifi_user'])) ? $annonce['wifi_user'] : null;
            $annonce['wifi_password'] = (!empty($annonce['wifi_password'])) ? $annonce['wifi_password'] : null;
            $annonce['is_tv_code'] = (!empty($annonce['is_tv_code'])) ? 'Oui' : 'Non';
            $annonce['tv_code'] = (!empty($annonce['tv_code'])) ? $annonce['tv_code'] : null;
            $annonce['is_bags_deposit'] = (!empty($annonce['is_bags_deposit'])) ? 'Oui' : 'Non';
            $annonce['bags_deposit_rules'] = (!empty($annonce['bags_deposit_rules'])) ? $annonce['bags_deposit_rules'] : null;
            $annonce['trash_location'] = (!empty($annonce['trash_location'])) ? $annonce['trash_location'] : null;

            unset($annonce['consommables_list']);
            unset($annonce['reglement_list']);
            unset($annonce['equipements_list']);

            // if ($destination_type != 'chrome') {
            unset($annonce['key_box_code']);
            // }

            return $annonce;
        }
    }

    /**
     * Send Prom message to messages
     * @access_level: 0
     * @return array List of results
     **/
    public function sendPromMessage()
    {
        $db = \Nx\DI::get('db');

        $day_to_check = date('Y-m-d 00:00:00', strtotime('-11 days'));

        $all_bookings = $db->query("SELECT * FROM bookings WHERE booking_end_date='$day_to_check' AND prom_message_sent=0")->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($all_bookings)) {
            foreach ($all_bookings as $booking) {
                if (!empty($booking['phone'])) {
                    $phone = $booking['phone'];

                    if (strpos($phone, '+33') === 0) {
                        // echo "Le numéro commence par +33";
                    } elseif (strpos($phone, '33') === 0) {
                        // echo "Le numéro commence par 33";
                    } else {
                        continue;
                    }

                    try {
                        //SEND_SMS
                        $sender = 'Revelation';
                        $text_to_send = "Ce que l'on croit savoir est-il vraiment la vérité ? Découvrez une série qui éclaire les zones d'ombre. Accédez ici https://revelation.vision";
                        $token = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJzdWIiOiIxMTQxNDUiLCJpYXQiOjE3NDE3MjYyNTcuNzY4MDR9.bCkFT_teC9G96mXoYwEdNcYLZBh1oJb_Qw7XWLwPQYg';

                        //Send SMS with SMSFactor
                        $phone = str_replace('+', '', $booking['phone']);

                        $url = 'https://api.smsfactor.com/send?text=' . $text_to_send . '&to=' . $phone . '&sender=' . $sender . '&token=' . $token;
                        file_get_contents($url);

                        $booking_id = $booking['id'];

                        $db->query("UPDATE bookings SET prom_message_sent=1 WHERE id=$booking_id");
                    } catch (Exception $e) {
                    }
                }
            }
        }
    }
}
