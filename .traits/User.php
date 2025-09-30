<?php

/**
* AUTO GENERATED FILE, DON'T CHANGE IT DIRECTLY !
**/

namespace Nx\RestAPI\Traits;


trait User {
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
  'use_jaffiche_complet' => 
  array (
    'filter' => 257,
  ),
  'jaffiche_complet_group_name' => 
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
  'notification_tickets_allowed' => 
  array (
    'filter' => 257,
  ),
  'disable_extra_disclaimer_video' => 
  array (
    'filter' => 257,
  ),
  'guide_theme' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'onboarding' => 
  array (
    'filter' => 257,
  ),
  'father' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'internal_note' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'is_from_first_stripe_account' => 
  array (
    'filter' => 257,
  ),
  'active_plan' => 
  array (
    'filter' => 257,
  ),
  'accept_extra_tos' => 
  array (
    'filter' => 257,
  ),
  'first_call_date' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'first_call_feedback' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'first_call_status' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'second_call_date' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'second_call_feedback' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'second_call_status' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'recovery_date' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'recovery_channel' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'customer_feedback' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'next_step' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'calls_onboarding' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'have_left_review' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'stripe_phone' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'token' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'payment_method' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'payment_method_value' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'extra_member_until' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'member_until' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'autorenew' => 
  array (
    'filter' => 257,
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
  'platforms_to_deal_with' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'beds24_invite_code' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'beds24_refresh_token' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'beds24_auth_token' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'beds24_auth_token_last_refresh' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'personal_token' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'personal_header' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'old_stripe_id' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'revolut_customer_id' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'revolut_payment_method_id' => 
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
);
  protected static $_nx_key = "id";
  protected static $_nx_required = array (
  'id' => 1,
  'username' => 1,
  'email' => 1,
  'password' => 1,
  'use_jaffiche_complet' => 1,
  'max_annonces' => 1,
  'channel_synchro_done' => 1,
  'use_albert_guide' => 1,
  'use_albert_team_guide' => 1,
  'notification_tickets_allowed' => 1,
  'disable_extra_disclaimer_video' => 1,
  'guide_theme' => 1,
  'onboarding' => 1,
  'is_from_first_stripe_account' => 1,
  'active_plan' => 1,
  'accept_extra_tos' => 1,
  'autorenew' => 1,
  'registration_platform' => 1,
);
  protected static $_nx_clear_key_on_post = true;

  public static function _nx_getKey() {
    return self::$_nx_key;
  }

  protected static function _nx_sqlForList(Array & $params = array()) {
    $bind = [];

    $filters = self::_nx_prepareFiltersForList($params, $bind, "user");

    $sql = \Nx\SQL::query("user");

    if(! empty($params["fields"])) {
      $sql->fields($params['fields']);
    }

    if(!empty($filters) && count($filters)) {
      $sql->where($filters);
    }

    if(isset($params['order'])) {
      $sql->orderBy($params['order']);
    }

    if(!empty($params['calc_rows'])) {
      $sql->calcRows();
    }

    $params += ['limit' => "0,100000"];

    $sql->limit($params['limit']);
    $sql->param($bind);


    $params = $bind;

    return $sql;
  }

  protected static function _nx_sqlForGet(& $id, Array $params = array(), Array $acl_condition = array()) {

    $sql = \Nx\SQL::query("user");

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

  protected static function _nx_sqlForDelete(& $id, Array $acl_condition = array()) {

    $sql = \Nx\SQL::delete("user");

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

  protected static function _nx_sqlForUpdate($id, Array  & $params, Array $acl_condition = array() ) {

    $sql = \Nx\SQL::update("user")->param($params);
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

  protected static function _nx_sqlForCreate(Array  & $params ) {
    $sql = \Nx\SQL::insert("user")->param($params);


    return $sql;
  }

  protected function _nx_hide(Array $vars) {
    return $vars;
  }

  /*protected static function _nx_postCreate(User $object) {

  }*/

}

?>
