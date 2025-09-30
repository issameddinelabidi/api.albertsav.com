<?php 
                class UserList implements \JsonSerializable {
                use \Nx\RestAPI\Traits\UserList { 
_nx_sqlForList as __nx_sqlForList;
_nx_sqlForDelete as __nx_sqlForDelete;
_nx_sqlForUpdate as __nx_sqlForUpdate;
_nx_sqlForCreate as __nx_sqlForCreate;
_nx_sqlForGet as __nx_sqlForGet;  } 
 
/**
* @access_level: 100
**/
protected static function _nx_sqlForList (Array & $params = array()) {
                    return self::__nx_sqlForList($params);
                    }

/**
* @access_level: 100
**/
protected static function _nx_sqlForDelete (& $id, Array $acl_condition = array()) {
                    return self::__nx_sqlForDelete($id, $acl_condition);
                    }

/**
* @access_level: 100
**/
protected static function _nx_sqlForUpdate ($id, Array  & $params, Array $acl_condition = array() ) {
                    return self::__nx_sqlForUpdate($id, $params, $acl_condition);
                    }

/**
* @access_level: 100
**/
protected static function _nx_sqlForCreate (Array  & $params) {
                    return self::__nx_sqlForCreate($params);
                    }

/**
* @access_level: 100
**/
protected static function _nx_sqlForGet (& $id, Array $params = array(), Array $acl_condition = array()) {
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

        // $vars['active_subscription'] = ($vars['member_until'] > date('Y-m-d')) ? true : false;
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

        return $vars;
    }

  }
