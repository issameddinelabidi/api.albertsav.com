<?php

/**
* AUTO GENERATED FILE, DON'T CHANGE IT DIRECTLY !
**/

namespace Nx\RestAPI\Traits;


trait UserList {
  use \Nx\RestAPI\BaseTrait;

  protected static $_nx_filter = array (
  'id' => 
  array (
    'filter' => 257,
  ),
  'unique_id' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'stripe_id' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'username' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'email' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'password' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'first_name' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'last_name' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'direct_phone' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'emergency_phone' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'cleaning_number' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'technical_service_number' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'avatar' => 
  array (
    'filter' => 257,
  ),
  'avatar_file_name' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'avatar_url' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'max_annonces' => 
  array (
    'filter' => 257,
  ),
  'infos_comp' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'channel_manager' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'promo_code' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'subscription_price' => 
  array (
    'filter' => 257,
  ),
  'second_promo_code' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'second_subscription_price' => 
  array (
    'filter' => 257,
  ),
  'promo_code_infos' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'amount_due' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'amount_paid' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'channel_manager_used' => 
  array (
    'filter' => 257,
  ),
  'channel_api' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'channel_synchro_done' => 
  array (
    'filter' => 257,
  ),
  'use_albert_guide' => 
  array (
    'filter' => 257,
  ),
  'use_albert_team_guide' => 
  array (
    'filter' => 257,
  ),
  'onboarding' => 
  array (
    'filter' => 257,
  ),
  'member_until' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'extra_member_until' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'access_level' => 
  array (
    'filter' => 257,
  ),
  'registration_platform' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'creation_date' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'change_dt' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'deleted' => 
  array (
    'filter' => 257,
  ),
  'added_annonces' => 
  array (
    'filter' => 257,
  ),
  'active_annonces' => 
  array (
    'filter' => 257,
  ),
);
  protected static $_nx_key = "id";
  protected static $_nx_required = array (
  'id' => 1,
  'username' => 1,
  'email' => 1,
  'password' => 1,
  'max_annonces' => 1,
  'channel_synchro_done' => 1,
  'use_albert_guide' => 1,
  'use_albert_team_guide' => 1,
  'onboarding' => 1,
  'registration_platform' => 1,
);
  protected static $_nx_clear_key_on_post = true;

  public static function _nx_getKey() {
    return self::$_nx_key;
  }

  protected static function _nx_sqlForList(Array & $params = array()) {
    $bind = [];

    $filters = self::_nx_prepareFiltersForList($params, $bind, "user_list");

    $sql = \Nx\SQL::query("user_list");

    if(! empty($params["fields"])) {
      $sql->fields($params['fields']);
    }

    if(!empty($filters) && count($filters)) {
      $sql->where($filters);
    }

    if(isset($params['order'])) {
      $sql->orderBy($params['order']);
    }

    $params += ['limit' => "0,100000"];

    $sql->limit($params['limit']);
    $sql->param($bind);


    $params = $bind;

    return $sql;
  }

  protected static function _nx_sqlForGet(& $id, Array $params = array(), Array $acl_condition = array()) {

    $sql = \Nx\SQL::query("user_list");

    if(! empty($params["fields"])) {
      $sql->fields($params['fields']);
    }

    $sql->where("`id` = ?")->param($id);

    if(!empty($acl_condition)) {
      foreach($acl_condition as $f => $v) {
        if(empty(self::$_nx_filter[$f])) {
          continue;
        }

        $sql->where("`$f` = ?")->param($v);
      }
    }

    return $sql;


  }

  protected static function _nx_sqlForDelete(& $id, Array $acl_condition = array())  {  throw new \Exception('Method Not Allowed', 405);  } 

  protected static function _nx_sqlForUpdate($id, Array  & $params, Array $acl_condition = array() )  {  throw new \Exception('Method Not Allowed', 405);  } 

  protected static function _nx_sqlForCreate(Array  & $params )  {  throw new \Exception('Method Not Allowed', 405);  } 

  protected function _nx_hide(Array $vars) {
    return $vars;
  }

  /*protected static function _nx_postCreate(UserList $object) {

  }*/

}

?>
